<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderStatusService
{
    public function __construct(private readonly InventoryService $inventory) {}

    /**
     * Moves an order along its allowed path, records who did it and why, and
     * returns the stock when the order is cancelled.
     */
    public function transition(Order $order, string $to, ?User $by = null, ?string $note = null): Order
    {
        if (! $order->canTransitionTo($to)) {
            throw ValidationException::withMessages([
                'status' => __('souq.errors.invalid_transition', [
                    'from' => $order->statusLabel(),
                    'to' => __('souq.statuses.'.$to),
                ]),
            ]);
        }

        return DB::transaction(function () use ($order, $to, $by, $note): Order {
            $from = $order->status;

            $attributes = ['status' => $to];

            if ($to === Order::STATUS_PAID) {
                $attributes['payment_status'] = 'paid';
            }

            if ($to === Order::STATUS_CANCELLED) {
                $this->inventory->restore($order);
            }

            $order->update($attributes);

            $order->history()->create([
                'from_status' => $from,
                'to_status' => $to,
                'note' => $note,
                'changed_by' => $by?->getKey(),
            ]);

            return $order->refresh();
        });
    }
}
