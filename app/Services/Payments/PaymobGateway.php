<?php

namespace App\Services\Payments;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Paymob (Egypt) — Accept API. Three steps: authenticate, register an order,
 * then ask for a payment key that the iframe uses. The webhook is verified
 * with Paymob's HMAC-SHA512 over the documented field order.
 *
 * No keys ship with this repository; without them the gateway refuses to run
 * and the fake gateway stays in charge.
 */
class PaymobGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'paymob';
    }

    public function initiate(Order $order): PaymentInitiation
    {
        $this->guardConfiguration();

        $base = config('souq.paymob.base_url');
        $amountCents = (int) round((float) $order->total * 100);

        $auth = Http::post($base.'/auth/tokens', ['api_key' => config('souq.paymob.api_key')])
            ->throw()->json('token');

        $registered = Http::post($base.'/ecommerce/orders', [
            'auth_token' => $auth,
            'delivery_neighbourhood' => $order->city,
            'amount_cents' => $amountCents,
            'currency' => $order->currency,
            'merchant_order_id' => $order->number,
            'items' => $order->items->map(fn ($item) => [
                'name' => $item->name,
                'amount_cents' => (int) round((float) $item->unit_price * 100),
                'quantity' => $item->quantity,
            ])->all(),
        ])->throw()->json();

        $key = Http::post($base.'/acceptance/payment_keys', [
            'auth_token' => $auth,
            'amount_cents' => $amountCents,
            'expiration' => 3600,
            'order_id' => $registered['id'],
            'currency' => $order->currency,
            'integration_id' => (int) config('souq.paymob.integration_id'),
            'billing_data' => [
                'first_name' => Str::before($order->customer_name, ' ') ?: $order->customer_name,
                'last_name' => Str::after($order->customer_name, ' ') ?: '-',
                'email' => $order->email,
                'phone_number' => $order->phone,
                'street' => $order->address,
                'city' => $order->city,
                'country' => 'EG',
            ],
        ])->throw()->json('token');

        return new PaymentInitiation(
            reference: (string) $registered['id'],
            redirectUrl: sprintf(
                '%s/acceptance/iframes/%s?payment_token=%s',
                $base,
                config('souq.paymob.iframe_id'),
                $key,
            ),
            payload: ['paymob_order_id' => $registered['id']],
        );
    }

    public function verifyWebhook(Request $request): WebhookResult
    {
        $this->guardConfiguration();

        $data = $request->all();
        $obj = $data['obj'] ?? [];

        $expected = $this->hmacFor($obj);
        $given = (string) ($data['hmac'] ?? ($request->query('hmac') ?? ''));

        if ($expected === '' || ! hash_equals($expected, $given)) {
            return new WebhookResult(valid: false, reference: null, status: 'failed', payload: $data);
        }

        $success = (bool) ($obj['success'] ?? false);

        return new WebhookResult(
            valid: true,
            reference: (string) ($obj['order']['id'] ?? ''),
            status: $success ? 'paid' : 'failed',
            payload: $data,
        );
    }

    /** Paymob's documented concatenation order. */
    private function hmacFor(array $obj): string
    {
        $fields = [
            'amount_cents', 'created_at', 'currency', 'error_occured', 'has_parent_transaction',
            'id', 'integration_id', 'is_3d_secure', 'is_auth', 'is_capture', 'is_refunded',
            'is_standalone_payment', 'is_voided', 'order', 'owner', 'pending',
            'source_data_pan', 'source_data_sub_type', 'source_data_type', 'success',
        ];

        $flat = '';

        foreach ($fields as $field) {
            $value = data_get($obj, $field);
            $flat .= is_bool($value) ? ($value ? 'true' : 'false') : (string) $value;
        }

        return hash_hmac('sha512', $flat, (string) config('souq.paymob.hmac_secret'));
    }

    private function guardConfiguration(): void
    {
        foreach (['api_key', 'integration_id', 'iframe_id', 'hmac_secret'] as $key) {
            if (blank(config('souq.paymob.'.$key))) {
                throw new \RuntimeException('Paymob is not configured: missing souq.paymob.'.$key);
            }
        }
    }
}
