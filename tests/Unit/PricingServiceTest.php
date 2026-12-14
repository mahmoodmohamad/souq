<?php

namespace Tests\Unit;

use App\Models\Cart;
use App\Services\CartService;
use App\Services\PricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\Concerns\BuildsStore;
use Tests\TestCase;

class PricingServiceTest extends TestCase
{
    use BuildsStore, RefreshDatabase;

    private function cartWith(array $variants, int $quantity = 1): Cart
    {
        $request = Request::create('/cart', 'GET');
        $request->setLaravelSession(app('session.store'));

        $cart = app(CartService::class)->current($request);

        foreach ($variants as $variant) {
            app(CartService::class)->add($cart, $variant, $quantity);
        }

        return $cart->fresh(['items.variant.product']);
    }

    public function test_line_totals_and_subtotal(): void
    {
        [, $variants] = $this->product(['price' => 200]);
        $cart = $this->cartWith([$variants[0]], 3);

        $pricing = app(PricingService::class)->forCart($cart);

        $this->assertSame(600.0, $pricing['subtotal']);
        $this->assertSame(600.0, $pricing['total']);
    }

    public function test_a_percentage_coupon_is_capped_by_max_discount(): void
    {
        [, $variants] = $this->product(['price' => 1000]);
        $this->coupon(['code' => 'P20', 'type' => 'percent', 'value' => 20, 'max_discount' => 150]);

        $cart = $this->cartWith([$variants[0]]);
        $cart->update(['coupon_code' => 'P20']);

        $pricing = app(PricingService::class)->forCart($cart->fresh(['items.variant.product']));

        $this->assertSame(150.0, $pricing['discount']);
        $this->assertSame(850.0, $pricing['total']);
    }

    public function test_a_fixed_coupon_never_exceeds_the_subtotal(): void
    {
        [, $variants] = $this->product(['price' => 100]);
        $this->coupon(['code' => 'BIG', 'type' => 'fixed', 'value' => 500]);

        $cart = $this->cartWith([$variants[0]]);
        $cart->update(['coupon_code' => 'BIG']);

        $pricing = app(PricingService::class)->forCart($cart->fresh(['items.variant.product']));

        $this->assertSame(100.0, $pricing['discount']);
        $this->assertSame(0.0, $pricing['total']);
    }

    public function test_a_minimum_subtotal_blocks_the_coupon(): void
    {
        [, $variants] = $this->product(['price' => 100]);
        $this->coupon(['code' => 'MIN', 'min_subtotal' => 500]);

        $cart = $this->cartWith([$variants[0]]);
        $cart->update(['coupon_code' => 'MIN']);

        $pricing = app(PricingService::class)->forCart($cart->fresh(['items.variant.product']));

        $this->assertSame(0.0, $pricing['discount']);
        $this->assertNotNull($pricing['coupon_error']);
    }

    public function test_shipping_is_free_above_the_threshold(): void
    {
        [, $variants] = $this->product(['price' => 2000]);
        $zone = $this->zone(50, 1500);

        $cart = $this->cartWith([$variants[0]]);

        $pricing = app(PricingService::class)->forCart($cart, $zone);

        $this->assertSame(0.0, $pricing['shipping']);
        $this->assertSame(2000.0, $pricing['total']);
    }

    public function test_shipping_is_charged_below_the_threshold(): void
    {
        [, $variants] = $this->product(['price' => 300]);
        $zone = $this->zone(50, 1500);

        $pricing = app(PricingService::class)->forCart($this->cartWith([$variants[0]]), $zone);

        $this->assertSame(50.0, $pricing['shipping']);
        $this->assertSame(350.0, $pricing['total']);
    }

    public function test_tax_is_extracted_from_the_price(): void
    {
        [, $variants] = $this->product(['price' => 114, 'tax_rate' => 14]);
        $pricing = app(PricingService::class)->forCart($this->cartWith([$variants[0]]));

        $this->assertSame(14.0, $pricing['tax']);
    }
}
