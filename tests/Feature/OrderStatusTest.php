<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Services\OrderStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\BuildsStore;
use Tests\TestCase;

class OrderStatusTest extends TestCase
{
    use BuildsStore, RefreshDatabase;

    private function placedOrder(int $quantity = 2, int $stock = 10): array
    {
        [, $variants] = $this->product([], [['stock' => $stock]]);
        $zone = $this->zone(0);

        $this->post('/cart', ['variant_id' => $variants[0]->id, 'quantity' => $quantity]);
        $this->post('/checkout', $this->checkoutPayload($zone));

        return [Order::firstOrFail(), $variants[0]->fresh()];
    }

    public function test_an_order_walks_the_allowed_path(): void
    {
        [$order] = $this->placedOrder();
        $service = app(OrderStatusService::class);

        $service->transition($order, Order::STATUS_PAID);
        $this->assertSame('paid', $order->fresh()->payment_status);

        $service->transition($order->fresh(), Order::STATUS_SHIPPED);
        $service->transition($order->fresh(), Order::STATUS_DELIVERED);

        $this->assertSame(Order::STATUS_DELIVERED, $order->fresh()->status);
        $this->assertSame(4, $order->history()->count());
    }

    public function test_an_illegal_transition_is_rejected(): void
    {
        [$order] = $this->placedOrder();

        $this->expectException(ValidationException::class);

        app(OrderStatusService::class)->transition($order, Order::STATUS_DELIVERED);
    }

    public function test_cancelling_returns_the_stock(): void
    {
        [$order, $variant] = $this->placedOrder(quantity: 3, stock: 10);

        $this->assertSame(7, $variant->stock);

        app(OrderStatusService::class)->transition($order, Order::STATUS_CANCELLED);

        $this->assertSame(10, $variant->fresh()->stock);
        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);
    }

    public function test_a_delivered_order_cannot_be_cancelled(): void
    {
        [$order] = $this->placedOrder();
        $service = app(OrderStatusService::class);

        $service->transition($order, Order::STATUS_PAID);
        $service->transition($order->fresh(), Order::STATUS_SHIPPED);
        $service->transition($order->fresh(), Order::STATUS_DELIVERED);

        $this->expectException(ValidationException::class);

        $service->transition($order->fresh(), Order::STATUS_CANCELLED);
    }
}
