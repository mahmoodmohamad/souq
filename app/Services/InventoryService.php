<?php

namespace App\Services;

use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    /**
     * Takes stock off a variant inside the caller's transaction. The row is
     * locked so two shoppers cannot buy the same last item.
     */
    public function take(ProductVariant $variant, int $quantity): void
    {
        $locked = ProductVariant::query()->lockForUpdate()->find($variant->getKey());

        if (! $locked || $locked->stock < $quantity) {
            throw ValidationException::withMessages([
                'quantity' => __('souq.errors.not_enough_stock', ['available' => $locked?->stock ?? 0]),
            ]);
        }

        $locked->decrement('stock', $quantity);
    }

    /** Puts the stock back when an order is cancelled. */
    public function restore(Order $order): void
    {
        foreach ($order->items as $item) {
            if ($item->variant_id) {
                ProductVariant::query()->whereKey($item->variant_id)->increment('stock', $item->quantity);
            }
        }
    }
}
