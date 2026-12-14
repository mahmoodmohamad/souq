<?php

namespace App\Support;

use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;

/** Shapes API payloads so the JSON contract stays stable as models change. */
class ApiPresenter
{
    public static function product(Product $product): array
    {
        return [
            'id' => $product->id,
            'name' => $product->label(),
            'slug' => $product->slug,
            'sku' => $product->sku,
            'description' => $product->descriptionText(),
            'price' => (float) $product->price,
            'price_from' => $product->priceFrom(),
            'currency' => $product->currency,
            'category' => $product->category?->label(),
            'in_stock' => $product->inStock(),
            'images' => $product->images->map(fn ($image) => $image->url())->all(),
            'variants' => $product->variants->map(fn ($variant) => [
                'id' => $variant->id,
                'sku' => $variant->sku,
                'name' => $variant->label(),
                'price' => $variant->effectivePrice(),
                'stock' => $variant->stock,
                'options' => $variant->attributeValues->map(fn ($value) => $value->label())->all(),
            ])->all(),
        ];
    }

    public static function cart(?Cart $cart, array $pricing): array
    {
        return [
            'items' => collect($pricing['lines'])->map(fn ($line) => [
                'item_id' => $line['item_id'],
                'variant_id' => $line['variant_id'],
                'name' => $line['name'],
                'variant' => $line['variant'],
                'quantity' => $line['quantity'],
                'unit_price' => $line['unit_price'],
                'line_total' => $line['line_total'],
            ])->all(),
            'coupon' => $pricing['coupon']?->code,
            'subtotal' => $pricing['subtotal'],
            'discount' => $pricing['discount'],
            'shipping' => $pricing['shipping'],
            'tax' => $pricing['tax'],
            'total' => $pricing['total'],
            'currency' => $cart?->currency ?? config('souq.currency'),
        ];
    }

    public static function order(Order $order): array
    {
        return [
            'number' => $order->number,
            'status' => $order->status,
            'payment_status' => $order->payment_status,
            'subtotal' => (float) $order->subtotal,
            'discount' => (float) $order->discount,
            'shipping' => (float) $order->shipping,
            'tax' => (float) $order->tax,
            'total' => (float) $order->total,
            'currency' => $order->currency,
            'placed_at' => optional($order->placed_at)->toIso8601String(),
            'items' => $order->items->map(fn ($item) => [
                'name' => $item->name,
                'sku' => $item->sku,
                'unit_price' => (float) $item->unit_price,
                'quantity' => $item->quantity,
                'line_total' => (float) $item->line_total,
            ])->all(),
        ];
    }
}
