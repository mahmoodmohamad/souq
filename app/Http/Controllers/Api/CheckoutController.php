<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Models\ShippingZone;
use App\Services\CartService;
use App\Services\OrderService;
use App\Support\ApiPresenter;
use Illuminate\Http\JsonResponse;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $carts,
        private readonly OrderService $orders,
    ) {}

    public function store(CheckoutRequest $request): JsonResponse
    {
        $cart = $this->carts->current($request, create: false);

        if (! $cart || $cart->items->isEmpty()) {
            return response()->json(['message' => __('souq.errors.cart_empty')], 422);
        }

        $zone = ShippingZone::active()->findOrFail($request->integer('shipping_zone_id'));

        ['order' => $order, 'initiation' => $initiation] = $this->orders->place(
            cart: $cart,
            data: $request->safe()->only(['customer_name', 'email', 'phone', 'address', 'city', 'notes']),
            zone: $zone,
            couponCode: $request->input('coupon_code'),
            user: $request->user(),
        );

        return response()->json([
            'data' => ApiPresenter::order($order->load('items')),
            'payment' => [
                'gateway' => $order->payment_gateway,
                'reference' => $initiation->reference,
                'redirect_url' => $initiation->redirectUrl,
            ],
        ], 201);
    }
}
