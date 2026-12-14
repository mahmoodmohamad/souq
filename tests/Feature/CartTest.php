<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsStore;
use Tests\TestCase;

class CartTest extends TestCase
{
    use BuildsStore, RefreshDatabase;

    public function test_a_variant_can_be_added_to_the_cart(): void
    {
        [$product, $variants] = $this->product();

        $this->post('/cart', ['variant_id' => $variants[0]->id, 'quantity' => 2])
            ->assertRedirect();

        $this->get('/cart')->assertOk()->assertSee($product->name);

        $this->assertDatabaseHas('cart_items', ['variant_id' => $variants[0]->id, 'quantity' => 2]);
    }

    public function test_you_cannot_add_more_than_the_stock(): void
    {
        [, $variants] = $this->product([], [['stock' => 2]]);

        $this->post('/cart', ['variant_id' => $variants[0]->id, 'quantity' => 3])
            ->assertSessionHasErrors('quantity');

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_quantity_can_be_updated_and_the_item_removed(): void
    {
        [, $variants] = $this->product([], [['stock' => 10]]);

        $this->post('/cart', ['variant_id' => $variants[0]->id, 'quantity' => 1]);

        $item = CartItem::firstOrFail();

        $this->patch('/cart/'.$item->id, ['quantity' => 4])->assertRedirect();
        $this->assertSame(4, $item->fresh()->quantity);

        $this->delete('/cart/'.$item->id)->assertRedirect();
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_an_invalid_coupon_is_rejected(): void
    {
        [, $variants] = $this->product();
        $this->post('/cart', ['variant_id' => $variants[0]->id]);

        $this->post('/cart/coupon', ['coupon_code' => 'NOPE'])
            ->assertSessionHasErrors('coupon_code');

        $this->assertDatabaseCount('coupons', 0);
    }

    public function test_a_valid_coupon_is_stored_on_the_cart(): void
    {
        [, $variants] = $this->product(['price' => 1000]);
        $this->coupon(['code' => 'OK10']);
        $this->post('/cart', ['variant_id' => $variants[0]->id]);

        $this->post('/cart/coupon', ['coupon_code' => 'OK10'])->assertRedirect();

        $this->assertSame('OK10', Cart::first()->coupon_code);
    }

    public function test_an_expired_coupon_is_rejected(): void
    {
        [, $variants] = $this->product(['price' => 1000]);
        $this->coupon(['code' => 'OLD', 'ends_at' => now()->subDay()]);
        $this->post('/cart', ['variant_id' => $variants[0]->id]);

        $this->post('/cart/coupon', ['coupon_code' => 'OLD'])->assertSessionHasErrors('coupon_code');
    }
}
