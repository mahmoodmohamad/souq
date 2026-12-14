<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Models\Order;
use App\Models\ShippingZone;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\Payments\FakeGateway;
use App\Services\PricingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $carts,
        private readonly PricingService $pricing,
        private readonly OrderService $orders,
    ) {}

    public function show(Request $request): View|RedirectResponse
    {
        $cart = $this->carts->current($request, create: false);

        if (! $cart || $cart->items->isEmpty()) {
            return redirect()->route('cart.index')->withErrors(['cart' => __('souq.errors.cart_empty')]);
        }

        $zones = ShippingZone::active()->orderBy('cost')->get();
        $zone = $zones->firstWhere('id', $request->integer('zone')) ?? $zones->first();

        return view('storefront.checkout', [
            'cart' => $cart,
            'zones' => $zones,
            'zone' => $zone,
            'pricing' => $this->pricing->forCart($cart, $zone, $cart->coupon_code),
        ]);
    }

    public function store(CheckoutRequest $request): RedirectResponse
    {
        $cart = $this->carts->current($request, create: false);

        if (! $cart || $cart->items->isEmpty()) {
            return redirect()->route('cart.index')->withErrors(['cart' => __('souq.errors.cart_empty')]);
        }

        $zone = ShippingZone::active()->findOrFail($request->integer('shipping_zone_id'));

        ['order' => $order, 'initiation' => $initiation] = $this->orders->place(
            cart: $cart,
            data: $request->safe()->only(['customer_name', 'email', 'phone', 'address', 'city', 'notes']),
            zone: $zone,
            couponCode: $request->input('coupon_code'),
            user: $request->user(),
        );

        $request->session()->put('souq.last_order', $order->number);

        if ($initiation->redirectUrl) {
            return redirect()->away($initiation->redirectUrl);
        }

        return redirect()->route('orders.confirmation', $order->number);
    }

    /** Stand-in for the gateway's hosted payment page, used by the fake gateway. */
    public function fakePay(Request $request, string $order, string $reference): View
    {
        abort_unless(config('souq.payment.default') === 'fake', 404);

        $model = Order::with('items')->where('number', $order)->firstOrFail();

        return view('storefront.fake-pay', [
            'order' => $model,
            'reference' => $reference,
        ]);
    }

    public function fakeComplete(Request $request, string $order): RedirectResponse
    {
        abort_unless(config('souq.payment.default') === 'fake', 404);

        $model = Order::where('number', $order)->firstOrFail();
        $reference = (string) $request->input('reference');
        $status = $request->input('outcome') === 'paid' ? 'paid' : 'failed';

        $response = app(WebhookController::class)->handle(
            Request::create('/webhooks/payments/fake', 'POST', [
                'reference' => $reference,
                'status' => $status,
                'signature' => FakeGateway::sign($reference, $status),
            ]),
            'fake',
        );

        abort_unless($response->getStatusCode() === 200, 400);

        return redirect()->route('orders.confirmation', $model->number);
    }
}
