<?php

namespace App\Http\Controllers;

use App\Http\Requests\AddToCartRequest;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Services\CartService;
use App\Services\PricingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(
        private readonly CartService $carts,
        private readonly PricingService $pricing,
    ) {}

    public function index(Request $request): View
    {
        $cart = $this->carts->current($request);

        return view('storefront.cart', [
            'cart' => $cart,
            'pricing' => $cart ? $this->pricing->forCart($cart) : null,
        ]);
    }

    public function add(AddToCartRequest $request): RedirectResponse
    {
        $cart = $this->carts->current($request);
        $variant = ProductVariant::with('product')->findOrFail($request->integer('variant_id'));

        $this->carts->add($cart, $variant, (int) $request->input('quantity', 1));

        return back()->with('status', __('souq.messages.added_to_cart'));
    }

    public function update(Request $request, CartItem $item): RedirectResponse
    {
        $request->validate(['quantity' => ['required', 'integer', 'min:0', 'max:99']]);

        $cart = $this->carts->current($request);

        abort_unless($cart && $item->cart_id === $cart->getKey(), 403);

        $this->carts->updateQuantity($cart, $item, (int) $request->input('quantity'));

        return back()->with('status', __('souq.messages.saved'));
    }

    public function remove(Request $request, CartItem $item): RedirectResponse
    {
        $cart = $this->carts->current($request);

        abort_unless($cart && $item->cart_id === $cart->getKey(), 403);

        $this->carts->remove($item);

        return back()->with('status', __('souq.messages.deleted'));
    }

    public function coupon(Request $request): RedirectResponse
    {
        $request->validate(['coupon_code' => ['nullable', 'string', 'max:40']]);

        $cart = $this->carts->current($request);

        abort_unless($cart, 404);

        $code = trim((string) $request->input('coupon_code'));

        [$coupon, $error] = $this->pricing->resolveCoupon($code, (float) $cart->items->sum(fn ($item) => $item->lineTotal()));

        if ($error) {
            return back()->withErrors(['coupon_code' => $error]);
        }

        $cart->update(['coupon_code' => $coupon?->code]);

        return back()->with('status', __('souq.cart.coupon_applied'));
    }
}
