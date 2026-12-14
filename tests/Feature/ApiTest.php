<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\BuildsStore;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use BuildsStore, RefreshDatabase;

    public function test_the_catalogue_is_public(): void
    {
        [$product] = $this->product(['name' => 'تيشيرت API']);

        $this->getJson('/api/products')->assertOk()->assertJsonPath('data.0.name', 'تيشيرت API');
        $this->getJson('/api/products/'.$product->slug)->assertOk()->assertJsonPath('data.slug', $product->slug);
        $this->getJson('/api/products/does-not-exist')->assertNotFound();
        $this->getJson('/api/categories')->assertOk();
    }

    public function test_a_customer_can_register_and_get_a_token(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'عميل جديد',
            'email' => 'new@souq.test',
            'password' => 'password-123',
            'device_name' => 'tests',
        ])->assertCreated();

        $this->assertNotEmpty($response->json('token'));
    }

    public function test_login_rejects_a_wrong_password(): void
    {
        $this->customer();

        $this->postJson('/api/login', [
            'email' => 'missing@souq.test',
            'password' => 'nope',
        ])->assertStatus(422);
    }

    public function test_the_cart_and_checkout_work_over_the_api(): void
    {
        $user = User::factory()->create([
            'role' => 'customer',
            'password' => Hash::make('password-123'),
        ]);

        [, $variants] = $this->product(['price' => 500], [['stock' => 5]]);
        $zone = $this->zone(0);

        $token = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'password-123',
        ])->json('token');

        $headers = ['Authorization' => 'Bearer '.$token];

        $this->withHeaders($headers)->postJson('/api/cart', ['variant_id' => $variants[0]->id, 'quantity' => 2])
            ->assertOk()
            ->assertJsonPath('data.items.0.quantity', 2);

        $this->withHeaders($headers)->postJson('/api/checkout', $this->checkoutPayload($zone))
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('payment.gateway', 'fake');

        $order = Order::firstOrFail();

        $this->assertSame(3, $variants[0]->fresh()->stock);
        $this->assertSame($user->id, $order->user_id);

        $this->withHeaders($headers)->getJson('/api/orders')
            ->assertOk()
            ->assertJsonPath('data.0.number', $order->number);
    }

    public function test_the_cart_requires_a_token(): void
    {
        $this->getJson('/api/cart')->assertUnauthorized();
    }

    public function test_an_order_cannot_be_read_by_another_customer(): void
    {
        [, $variants] = $this->product();
        $zone = $this->zone(0);

        $this->post('/cart', ['variant_id' => $variants[0]->id]);
        $this->post('/checkout', $this->checkoutPayload($zone));

        $order = Order::firstOrFail();
        $stranger = User::factory()->create(['role' => 'customer']);
        $token = $stranger->createToken('tests')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/orders/'.$order->id)
            ->assertForbidden();
    }

    public function test_a_coupon_can_be_applied_over_the_api(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        $token = $user->createToken('tests')->plainTextToken;

        [, $variants] = $this->product(['price' => 1000]);
        $this->coupon(['code' => 'API10', 'type' => 'percent', 'value' => 10]);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/cart', ['variant_id' => $variants[0]->id]);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/cart/coupon', ['coupon_code' => 'API10'])
            ->assertOk()
            ->assertJsonPath('data.coupon', 'API10')
            ->assertJsonPath('data.discount', 100);
    }
}
