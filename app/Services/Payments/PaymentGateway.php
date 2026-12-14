<?php

namespace App\Services\Payments;

use App\Models\Order;
use Illuminate\Http\Request;

/**
 * Every gateway speaks these three calls, so checkout never knows which one
 * is live and tests can run against the fake.
 */
interface PaymentGateway
{
    public function name(): string;

    /** Starts a payment and returns the reference the webhook will quote. */
    public function initiate(Order $order): PaymentInitiation;

    /** Checks the webhook really came from the gateway and says what happened. */
    public function verifyWebhook(Request $request): WebhookResult;
}
