<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Services\OrderStatusService;
use App\Services\Payments\GatewayManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WebhookController extends Controller
{
    public function __construct(
        private readonly GatewayManager $gateways,
        private readonly OrderStatusService $statuses,
    ) {}

    /**
     * The only place a payment becomes real. The gateway's signature is
     * verified before anything is written, and the update is idempotent.
     */
    public function handle(Request $request, string $gateway): JsonResponse
    {
        $result = $this->gateways->driver($gateway)->verifyWebhook($request);

        if (! $result->valid || ! $result->reference) {
            return response()->json(['status' => 'rejected'], 400);
        }

        $payment = Payment::query()->where('reference', $result->reference)->first();

        if (! $payment) {
            return response()->json(['status' => 'unknown_reference'], 404);
        }

        DB::transaction(function () use ($payment, $result): void {
            $order = Order::with('items')->findOrFail($payment->order_id);

            if ($result->status === 'paid') {
                if ($payment->status !== Payment::STATUS_PAID) {
                    $payment->update(['status' => Payment::STATUS_PAID, 'payload' => $result->payload]);
                }

                if ($order->status === Order::STATUS_PENDING) {
                    $this->statuses->transition($order, Order::STATUS_PAID, null, __('souq.messages.order_paid'));
                }

                return;
            }

            $payment->update(['status' => Payment::STATUS_FAILED, 'payload' => $result->payload]);
            $order->update(['payment_status' => 'failed']);
        });

        return response()->json(['status' => 'ok']);
    }
}
