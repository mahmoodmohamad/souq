<?php

namespace Tests\Concerns;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingZone;
use App\Models\User;

trait BuildsStore
{
    protected function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    protected function customer(): User
    {
        return User::factory()->create(['role' => User::ROLE_CUSTOMER]);
    }

    protected function category(string $name = 'ملابس', ?Category $parent = null): Category
    {
        return Category::create([
            'parent_id' => $parent?->id,
            'name' => $name,
            'slug' => 'cat-'.strtolower(str_replace(' ', '-', $name)).'-'.random_int(100, 999),
            'is_active' => true,
        ]);
    }

    /**
     * @param  array<int, array{sku?: string, stock?: int, price?: float|null}>  $variants
     * @return array{0: Product, 1: array<int, ProductVariant>}
     */
    protected function product(array $overrides = [], array $variants = [['stock' => 10]]): array
    {
        $category = $overrides['category_id'] ?? $this->category()->id;

        $product = Product::create(array_merge([
            'category_id' => $category,
            'name' => 'تيشيرت',
            'slug' => 'tee-'.random_int(1000, 9999),
            'sku' => 'P-'.random_int(1000, 9999),
            'price' => 400,
            'tax_rate' => 14,
            'currency' => 'EGP',
            'is_active' => true,
        ], $overrides));

        $made = [];

        foreach ($variants as $index => $variant) {
            $made[] = $product->variants()->create([
                'sku' => $variant['sku'] ?? $product->sku.'-'.$index,
                'name' => $variant['name'] ?? 'مقاس '.$index,
                'price' => $variant['price'] ?? null,
                'stock' => $variant['stock'] ?? 10,
                'is_active' => $variant['is_active'] ?? true,
                'position' => $index,
            ]);
        }

        return [$product->fresh(['variants', 'images']), $made];
    }

    protected function zone(float $cost = 50, ?float $freeOver = null): ShippingZone
    {
        return ShippingZone::create([
            'name' => 'القاهرة', 'city' => 'القاهرة', 'cost' => $cost,
            'free_over' => $freeOver, 'is_active' => true,
        ]);
    }

    protected function coupon(array $overrides = []): Coupon
    {
        return Coupon::create(array_merge([
            'code' => 'TEST10', 'type' => Coupon::TYPE_PERCENT, 'value' => 10,
            'is_active' => true,
        ], $overrides));
    }

    /** @return array<string, mixed> */
    protected function checkoutPayload(ShippingZone $zone, array $overrides = []): array
    {
        return array_merge([
            'customer_name' => 'محمود',
            'email' => 'buyer@souq.test',
            'phone' => '01000000000',
            'address' => 'شارع ١',
            'city' => 'القاهرة',
            'shipping_zone_id' => $zone->id,
        ], $overrides);
    }
}
