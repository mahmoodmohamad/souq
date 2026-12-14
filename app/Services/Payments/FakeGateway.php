<?php

namespace App\Services\Payments;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Development and test gateway: no network, no keys, deterministic. It is the
 * default in .env.example and the only gateway the test suite uses.
 */
class FakeGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'fake';
    }

    public function initiate(Order $order): PaymentInitiation
    {
        $reference = 'fake_'.Str::uuid()->toString();

        return new PaymentInitiation(
            reference: $reference,
            redirectUrl: route('checkout.fake', ['order' => $order->number, 'reference' => $reference]),
            payload: ['order' => $order->number, 'amount' => (float) $order->total],
        );
    }

    public function verifyWebhook(Request $request): WebhookResult
    {
        $reference = (string) $request->input('reference', '');
        $status = (string) $request->input('status', 'failed');

        // A real gateway signs the payload; the fake checks a shared-secret
        // signature so the "reject unsigned webhooks" path is testable.
        $expected = hash_hmac('sha256', $reference.'|'.$status, (string) config('app.key'));
        $valid = $reference !== '' && hash_equals($expected, (string) $request->input('signature', ''));

        return new WebhookResult(
            valid: $valid,
            reference: $reference ?: null,
            status: in_array($status, ['paid', 'failed'], true) ? $status : 'failed',
            payload: $request->all(),
        );
    }

    /** Helper used by the fake checkout screen and the tests. */
    public static function sign(string $reference, string $status): string
    {
        return hash_hmac('sha256', $reference.'|'.$status, (string) config('app.key'));
    }
}
