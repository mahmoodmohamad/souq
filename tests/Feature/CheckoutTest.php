<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsStore;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use BuildsStore, RefreshDatabase;

    public function test_an_empty_cart_cannot_check_out(): void
    {
        $this->get('/checkout')->assertRedirect('/cart');
    }

    public function test_placing_an_order_creates_it_and_takes_the_stock(): void
    {
        [$product, $variants] = $this->product(['price' => 400], [['stock' => 10]]);
        $zone = $this->zone(50, 1500);

        $this->post('/cart', ['variant_id' => $variants[0]->id, 'quantity' => 3]);

        $response = $this->post('/checkout', $this->checkoutPayload($zone));

        $order = Order::with('items')->firstOrFail();

        $response->assertRedirect();

        $this->assertSame(Order::STATUS_PENDING, $order->status);
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertSame('1200.00', $order->subtotal);
        $this->assertSame('50.00', $order->shipping);
        $this->assertSame('1250.00', $order->total);
        $this->assertCount(1, $order->items);
        $this->assertSame(3, $order->items->first()->quantity);

        // stock went from 10 to 7
        $this->assertSame(7, $variants[0]->fresh()->stock);

        // a pending payment exists for the fake gateway
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'gateway' => 'fake', 'status' => 'pending']);

        // the cart is empty again
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_a_coupon_lowers_the_order_total(): void
    {
        [, $variants] = $this->product(['price' => 1000]);
        $zone = $this->zone(0);
        $this->coupon(['code' => 'SAVE10', 'type' => 'percent', 'value' => 10]);

        $this->post('/cart', ['variant_id' => $variants[0]->id]);
        $this->post('/checkout', $this->checkoutPayload($zone, ['coupon_code' => 'SAVE10']));

        $order = Order::firstOrFail();

        $this->assertSame('100.00', $order->discount);
        $this->assertSame('900.00', $order->total);
        $this->assertSame(1, Coupon::first()->used_count);
    }

    public function test_checkout_fails_when_the_stock_ran_out_after_adding_to_cart(): void
    {
        [, $variants] = $this->product([], [['stock' => 5]]);
        $zone = $this->zone();

        $this->post('/cart', ['variant_id' => $variants[0]->id, 'quantity' => 5]);

        // someone else bought the stock in the meantime
        $variants[0]->update(['stock' => 1]);

        $this->post('/checkout', $this->checkoutPayload($zone))->assertSessionHasErrors('quantity');

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(1, $variants[0]->fresh()->stock);
    }

    public function test_a_guest_can_check_out_and_reach_the_confirmation_page(): void
    {
        [, $variants] = $this->product();
        $zone = $this->zone(0);

        $this->post('/cart', ['variant_id' => $variants[0]->id]);
        $this->post('/checkout', $this->checkoutPayload($zone));

        $order = Order::firstOrFail();

        $this->get('/order/'.$order->number)->assertOk()->assertSee($order->number);
    }

    public function test_the_customer_is_attached_when_signed_in(): void
    {
        [, $variants] = $this->product();
        $zone = $this->zone(0);
        $customer = $this->customer();

        $this->actingAs($customer)->post('/cart', ['variant_id' => $variants[0]->id]);
        $this->actingAs($customer)->post('/checkout', $this->checkoutPayload($zone));

        $this->assertSame($customer->id, Order::firstOrFail()->user_id);
    }

    public function test_the_coupon_cannot_be_reused_beyond_its_limit(): void
    {
        [, $variants] = $this->product(['price' => 500]);
        $zone = $this->zone(0);
        $this->coupon(['code' => 'ONCE', 'usage_limit' => 1, 'used_count' => 1]);

        $this->post('/cart', ['variant_id' => $variants[0]->id]);
        $this->post('/checkout', $this->checkoutPayload($zone, ['coupon_code' => 'ONCE']));

        $this->assertSame('0.00', Order::firstOrFail()->discount);
    }
}
