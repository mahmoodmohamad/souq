<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CartService
{
    public const SESSION_KEY = 'souq.cart_token';

    /** The cart for the signed-in user, or a guest cart tied to the session. */
    public function current(Request $request, bool $create = true): ?Cart
    {
        $user = $request->user();

        if ($user) {
            $cart = Cart::query()->where('user_id', $user->getKey())->latest('id')->first();

            if (! $cart && $create) {
                $cart = Cart::create(['user_id' => $user->getKey(), 'currency' => config('souq.currency')]);
            }

            return $cart?->load('items.variant.product');
        }

        $token = $request->session()->get(self::SESSION_KEY);

        if (! $token) {
            if (! $create) {
                return null;
            }

            $token = (string) Str::uuid();
            $request->session()->put(self::SESSION_KEY, $token);
        }

        $cart = Cart::query()->where('token', $token)->first();

        if (! $cart && $create) {
            $cart = Cart::create(['token' => $token, 'currency' => config('souq.currency')]);
        }

        return $cart?->load('items.variant.product');
    }

    public function add(Cart $cart, ProductVariant $variant, int $quantity = 1): CartItem
    {
        $quantity = max(1, $quantity);

        $item = $cart->items()->where('variant_id', $variant->getKey())->first();

        $wanted = $quantity + ($item?->quantity ?? 0);

        $this->guardStock($variant, $wanted);

        if ($item) {
            $item->update(['quantity' => $wanted]);

            return $item->refresh();
        }

        return $cart->items()->create([
            'variant_id' => $variant->getKey(),
            'quantity' => $quantity,
            'unit_price' => $variant->effectivePrice(),
        ]);
    }

    public function updateQuantity(Cart $cart, CartItem $item, int $quantity): ?CartItem
    {
        if ($quantity < 1) {
            $item->delete();

            return null;
        }

        $this->guardStock($item->variant, $quantity);

        $item->update(['quantity' => $quantity]);

        return $item->refresh();
    }

    public function remove(CartItem $item): void
    {
        $item->delete();
    }

    public function clear(Cart $cart): void
    {
        $cart->items()->delete();
        $cart->update(['coupon_code' => null]);
    }

    /** Moves a guest cart onto the user's cart after sign-in. */
    public function mergeGuestCart(Request $request, User $user): void
    {
        $token = $request->session()->pull(self::SESSION_KEY);

        if (! $token) {
            return;
        }

        $guest = Cart::query()->where('token', $token)->with('items')->first();

        if (! $guest || $guest->items->isEmpty()) {
            $guest?->delete();

            return;
        }

        $cart = Cart::firstOrCreate(
            ['user_id' => $user->getKey()],
            ['currency' => config('souq.currency')],
        );

        foreach ($guest->items as $item) {
            $existing = $cart->items()->where('variant_id', $item->variant_id)->first();

            if ($existing) {
                $existing->update(['quantity' => $existing->quantity + $item->quantity]);
            } else {
                $cart->items()->create($item->only(['variant_id', 'quantity', 'unit_price']));
            }
        }

        $guest->delete();
    }

    private function guardStock(ProductVariant $variant, int $wanted): void
    {
        if (! $variant->is_active) {
            throw ValidationException::withMessages([
                'quantity' => __('souq.errors.variant_unavailable'),
            ]);
        }

        if ($wanted > $variant->stock) {
            throw ValidationException::withMessages([
                'quantity' => __('souq.errors.not_enough_stock', ['available' => $variant->stock]),
            ]);
        }
    }
}
