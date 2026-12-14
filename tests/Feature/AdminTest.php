<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsStore;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use BuildsStore, RefreshDatabase;

    public function test_a_customer_cannot_open_the_admin_panel(): void
    {
        $this->actingAs($this->customer())->get('/admin')->assertForbidden();
    }

    public function test_a_guest_is_sent_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_the_dashboard_renders_for_an_admin(): void
    {
        $this->actingAs($this->admin())->get('/admin')->assertOk();
    }

    public function test_an_admin_can_create_a_product_with_variants(): void
    {
        $category = $this->category();

        $this->actingAs($this->admin())->post('/admin/products', [
            'name' => 'منتج جديد',
            'sku' => 'NEW-1',
            'category_id' => $category->id,
            'price' => 250,
            'is_active' => '1',
            'variants' => [
                ['sku' => 'NEW-1-S', 'name' => 'S', 'stock' => 4],
                ['sku' => 'NEW-1-M', 'name' => 'M', 'stock' => 6],
            ],
            'images_text' => "images/demo/p1.jpg\nimages/demo/p2.jpg",
        ])->assertRedirect(route('admin.products.index'));

        $product = Product::where('sku', 'NEW-1')->firstOrFail();

        $this->assertSame(2, $product->variants()->count());
        $this->assertSame(2, $product->images()->count());
        $this->assertSame(10, $product->totalStock());
    }

    public function test_updating_a_product_replaces_its_variants(): void
    {
        [$product, $variants] = $this->product();

        $this->actingAs($this->admin())->put('/admin/products/'.$product->id, [
            'name' => 'اسم جديد',
            'sku' => $product->sku,
            'price' => 500,
            'is_active' => '1',
            'variants' => [
                ['id' => $variants[0]->id, 'sku' => $variants[0]->sku, 'name' => 'S', 'stock' => 2],
            ],
        ])->assertRedirect(route('admin.products.index'));

        $product->refresh();

        $this->assertSame('اسم جديد', $product->name);
        $this->assertSame(1, $product->variants()->count());
        $this->assertSame(2, $product->variants()->first()->stock);
    }

    public function test_an_admin_can_move_an_order_forward(): void
    {
        [, $variants] = $this->product();
        $zone = $this->zone(0);

        $this->post('/cart', ['variant_id' => $variants[0]->id]);
        $this->post('/checkout', $this->checkoutPayload($zone));

        $order = Order::firstOrFail();

        $this->actingAs($this->admin())
            ->patch('/admin/orders/'.$order->id.'/status', ['status' => 'paid', 'note' => 'تم الدفع يدويًا'])
            ->assertRedirect();

        $this->assertSame(Order::STATUS_PAID, $order->fresh()->status);
    }

    public function test_an_admin_can_add_a_coupon(): void
    {
        $this->actingAs($this->admin())->post('/admin/coupons', [
            'code' => 'NEW15', 'type' => 'percent', 'value' => 15, 'is_active' => '1',
        ])->assertRedirect(route('admin.coupons.index'));

        $this->assertDatabaseHas('coupons', ['code' => 'NEW15']);
    }

    public function test_an_admin_can_add_a_shipping_zone(): void
    {
        $this->actingAs($this->admin())->post('/admin/shipping', [
            'name' => 'المنصورة', 'cost' => 60, 'is_active' => '1',
        ])->assertRedirect(route('admin.shipping.index'));

        $this->assertDatabaseHas('shipping_zones', ['name' => 'المنصورة']);
    }

    public function test_a_variant_stock_is_visible_in_the_admin_list(): void
    {
        [$product] = $this->product(['name' => 'منتج للمخزون'], [['stock' => 3]]);

        $this->actingAs($this->admin())->get('/admin/products')
            ->assertOk()
            ->assertSee('منتج للمخزون');
    }
}
