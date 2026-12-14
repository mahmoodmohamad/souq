<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Coupon;
use App\Models\ShippingZone;
use App\Support\Money;

/**
 * One place that turns a cart into money: line totals, coupon discount,
 * shipping and tax. Checkout, the cart page and the API all call this.
 */
class PricingService
{
    /** @return array{lines: array<int, array<string, mixed>>, subtotal: float, discount: float, shipping: float, tax: float, total: float, coupon: ?Coupon, coupon_error: ?string} */
    public function forCart(Cart $cart, ?ShippingZone $zone = null, ?string $couponCode = null): array
    {
        $cart->loadMissing('items.variant.product');

        $lines = [];
        $subtotal = 0.0;
        $tax = 0.0;

        foreach ($cart->items as $item) {
            $variant = $item->variant;
            $product = $variant?->product;

            if (! $variant || ! $product) {
                continue;
            }

            $unit = (float) $item->unit_price;
            $lineTotal = Money::round($unit * $item->quantity);
            $rate = (float) ($product->tax_rate ?? config('souq.tax_rate'));
            $lineTax = Money::round($lineTotal * $rate / (100 + $rate));

            $lines[] = [
                'item_id' => $item->getKey(),
                'variant_id' => $variant->getKey(),
                'product_id' => $product->getKey(),
                'name' => $product->label(),
                'variant' => $variant->label(),
                'sku' => $variant->sku,
                'quantity' => $item->quantity,
                'unit_price' => $unit,
                'line_total' => $lineTotal,
                'tax' => $lineTax,
                'image' => $product->coverImage(),
                'stock' => $variant->stock,
            ];

            $subtotal = Money::round($subtotal + $lineTotal);
            $tax = Money::round($tax + $lineTax);
        }

        [$coupon, $couponError] = $this->resolveCoupon($couponCode ?? $cart->coupon_code, $subtotal);
        $discount = $coupon ? $coupon->discountFor($subtotal) : 0.0;

        $shipping = $zone ? $zone->costFor(max(0, $subtotal - $discount)) : 0.0;
        $total = Money::round($subtotal - $discount + $shipping);

        return [
            'lines' => $lines,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'shipping' => $shipping,
            'tax' => $tax,
            'total' => $total,
            'coupon' => $coupon,
            'coupon_error' => $couponError,
        ];
    }

    /** @return array{0: ?Coupon, 1: ?string} */
    public function resolveCoupon(?string $code, float $subtotal): array
    {
        $code = trim((string) $code);

        if ($code === '') {
            return [null, null];
        }

        $coupon = Coupon::query()->where('code', $code)->usable()->first();

        if (! $coupon) {
            return [null, __('souq.errors.coupon_invalid')];
        }

        if ($coupon->isExhausted()) {
            return [null, __('souq.errors.coupon_exhausted')];
        }

        if (! $coupon->meetsMinimum($subtotal)) {
            return [null, __('souq.errors.coupon_minimum', ['amount' => Money::format($coupon->min_subtotal)])];
        }

        return [$coupon, null];
    }
}
