<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\FakeGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsStore;
use Tests\TestCase;

class WebhookTest extends TestCase
{
    use BuildsStore, RefreshDatabase;

    /** Places an order and returns [order, payment]. */
    private function placedOrder(): array
    {
        [, $variants] = $this->product(['price' => 300]);
        $zone = $this->zone(0);

        $this->post('/cart', ['variant_id' => $variants[0]->id]);
        $this->post('/checkout', $this->checkoutPayload($zone));

        return [Order::firstOrFail(), Payment::firstOrFail()];
    }

    public function test_a_webhook_with_a_bad_signature_is_rejected(): void
    {
        [$order, $payment] = $this->placedOrder();

        $this->postJson('/webhooks/payments/fake', [
            'reference' => $payment->reference,
            'status' => 'paid',
            'signature' => 'not-the-right-signature',
        ])->assertStatus(400);

        $this->assertSame(Order::STATUS_PENDING, $order->fresh()->status);
        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_a_valid_payment_webhook_marks_the_order_paid(): void
    {
        [$order, $payment] = $this->placedOrder();

        $this->postJson('/webhooks/payments/fake', [
            'reference' => $payment->reference,
            'status' => 'paid',
            'signature' => FakeGateway::sign($payment->reference, 'paid'),
        ])->assertOk();

        $order->refresh();

        $this->assertSame(Order::STATUS_PAID, $order->status);
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame(1, $order->history()->where('to_status', 'paid')->count());
    }

    public function test_a_repeated_webhook_is_idempotent(): void
    {
        [$order, $payment] = $this->placedOrder();

        $payload = [
            'reference' => $payment->reference,
            'status' => 'paid',
            'signature' => FakeGateway::sign($payment->reference, 'paid'),
        ];

        $this->postJson('/webhooks/payments/fake', $payload)->assertOk();
        $this->postJson('/webhooks/payments/fake', $payload)->assertOk();

        $this->assertSame(1, $order->history()->where('to_status', 'paid')->count());
        // one row for the order being placed, one for the payment
        $this->assertSame(2, $order->history()->count());
    }

    public function test_a_failed_payment_is_recorded_without_touching_the_order_status(): void
    {
        [$order, $payment] = $this->placedOrder();

        $this->postJson('/webhooks/payments/fake', [
            'reference' => $payment->reference,
            'status' => 'failed',
            'signature' => FakeGateway::sign($payment->reference, 'failed'),
        ])->assertOk();

        $order->refresh();

        $this->assertSame('failed', $payment->fresh()->status);
        $this->assertSame('failed', $order->payment_status);
        $this->assertSame(Order::STATUS_PENDING, $order->status);
    }

    public function test_an_unknown_reference_is_a_404(): void
    {
        $this->postJson('/webhooks/payments/fake', [
            'reference' => 'fake_missing',
            'status' => 'paid',
            'signature' => FakeGateway::sign('fake_missing', 'paid'),
        ])->assertStatus(404);
    }

    public function test_the_fake_payment_screen_completes_the_order(): void
    {
        [$order, $payment] = $this->placedOrder();

        $this->get('/checkout/fake/'.$order->number.'/'.$payment->reference)
            ->assertOk()
            ->assertSee($order->number);

        $this->post('/checkout/fake/'.$order->number, [
            'reference' => $payment->reference,
            'outcome' => 'paid',
        ])->assertRedirect(route('orders.confirmation', $order->number));

        $this->assertSame(Order::STATUS_PAID, $order->fresh()->status);
    }
}
