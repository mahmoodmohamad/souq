<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Order;
use App\Models\Payment;
use App\Models\ShippingZone;
use App\Models\User;
use App\Services\Payments\GatewayManager;
use App\Services\Payments\PaymentInitiation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(
        private readonly PricingService $pricing,
        private readonly InventoryService $inventory,
        private readonly GatewayManager $gateways,
    ) {}

    /**
     * Turns a cart into a pending order and starts a payment, all in one
     * transaction: stock is only taken if every line succeeds.
     *
     * @param  array{customer_name: string, email: string, phone: string, address: string, city: string, notes?: ?string}  $data
     * @return array{order: Order, initiation: PaymentInitiation}
     */
    public function place(Cart $cart, array $data, ?ShippingZone $zone, ?string $couponCode, ?User $user = null, ?string $gateway = null): array
    {
        $pricing = $this->pricing->forCart($cart, $zone, $couponCode);

        if ($pricing['lines'] === []) {
            throw ValidationException::withMessages(['cart' => __('souq.errors.cart_empty')]);
        }

        return DB::transaction(function () use ($cart, $data, $zone, $pricing, $user, $gateway): array {
            $order = Order::create([
                'number' => $this->nextNumber(),
                'user_id' => $user?->getKey(),
                'customer_name' => $data['customer_name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'address' => $data['address'],
                'city' => $data['city'],
                'shipping_zone_id' => $zone?->getKey(),
                'coupon_id' => $pricing['coupon']?->getKey(),
                'coupon_code' => $pricing['coupon']?->code,
                'subtotal' => $pricing['subtotal'],
                'discount' => $pricing['discount'],
                'shipping' => $pricing['shipping'],
                'tax' => $pricing['tax'],
                'total' => $pricing['total'],
                'currency' => config('souq.currency'),
                'status' => Order::STATUS_PENDING,
                'payment_status' => 'unpaid',
                'payment_gateway' => $gateway ?? config('souq.payment.default'),
                'notes' => $data['notes'] ?? null,
                'placed_at' => now(),
            ]);

            foreach ($pricing['lines'] as $line) {
                $variant = $cart->items->firstWhere('variant_id', $line['variant_id'])?->variant;

                if (! $variant) {
                    throw ValidationException::withMessages(['cart' => __('souq.errors.cart_empty')]);
                }

                $this->inventory->take($variant, $line['quantity']);

                $order->items()->create([
                    'product_id' => $line['product_id'],
                    'variant_id' => $line['variant_id'],
                    'name' => $line['name'],
                    'sku' => $line['sku'],
                    'unit_price' => $line['unit_price'],
                    'quantity' => $line['quantity'],
                    'line_total' => $line['line_total'],
                    'tax_amount' => $line['tax'],
                ]);
            }

            $order->history()->create([
                'from_status' => null,
                'to_status' => Order::STATUS_PENDING,
                'note' => __('souq.messages.order_placed'),
                'changed_by' => $user?->getKey(),
            ]);

            if ($pricing['coupon']) {
                $pricing['coupon']->increment('used_count');
            }

            $initiation = $this->gateways->driver($order->payment_gateway)->initiate($order);

            Payment::create([
                'order_id' => $order->getKey(),
                'gateway' => $order->payment_gateway,
                'reference' => $initiation->reference,
                'amount' => $order->total,
                'currency' => $order->currency,
                'status' => Payment::STATUS_PENDING,
                'payload' => $initiation->payload,
            ]);

            $cart->items()->delete();
            $cart->update(['coupon_code' => null]);

            return ['order' => $order->fresh(['items', 'history']), 'initiation' => $initiation];
        });
    }

    private function nextNumber(): string
    {
        do {
            $number = 'SQ-'.now()->format('ymd').'-'.Str::upper(Str::random(5));
        } while (Order::query()->where('number', $number)->exists());

        return $number;
    }
}
