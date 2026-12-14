<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Services\CartService;
use App\Services\PricingService;
use App\Support\ApiPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(
        private readonly CartService $carts,
        private readonly PricingService $pricing,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $cart = $this->carts->current($request);

        return response()->json(['data' => ApiPresenter::cart($cart, $this->pricing->forCart($cart, null, $cart->coupon_code))]);
    }

    public function add(Request $request): JsonResponse
    {
        $data = $request->validate([
            'variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
        ]);

        $cart = $this->carts->current($request);
        $variant = ProductVariant::with('product')->findOrFail($data['variant_id']);

        $this->carts->add($cart, $variant, (int) ($data['quantity'] ?? 1));

        return $this->show($request);
    }

    public function update(Request $request, CartItem $item): JsonResponse
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:0', 'max:99']]);

        $cart = $this->carts->current($request);

        abort_unless($item->cart_id === $cart->getKey(), 403);

        $this->carts->updateQuantity($cart, $item, (int) $data['quantity']);

        return $this->show($request);
    }

    public function remove(Request $request, CartItem $item): JsonResponse
    {
        $cart = $this->carts->current($request);

        abort_unless($item->cart_id === $cart->getKey(), 403);

        $this->carts->remove($item);

        return $this->show($request);
    }

    public function coupon(Request $request): JsonResponse
    {
        $data = $request->validate(['coupon_code' => ['nullable', 'string', 'max:40']]);

        $cart = $this->carts->current($request);
        $subtotal = (float) $cart->items->sum(fn (CartItem $item) => $item->lineTotal());

        [$coupon, $error] = $this->pricing->resolveCoupon($data['coupon_code'] ?? null, $subtotal);

        if ($error) {
            return response()->json(['message' => $error, 'errors' => ['coupon_code' => [$error]]], 422);
        }

        $cart->update(['coupon_code' => $coupon?->code]);

        return $this->show($request);
    }
}
