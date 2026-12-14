<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsStore;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use BuildsStore, RefreshDatabase;

    public function test_the_storefront_home_renders(): void
    {
        [$product] = $this->product(['is_featured' => true]);

        $this->get('/')->assertOk()->assertSee($product->name);
    }

    public function test_the_shop_lists_only_active_products(): void
    {
        [$visible] = $this->product(['name' => 'ظاهر']);
        [$hidden] = $this->product(['name' => 'مخفي', 'is_active' => false]);

        $this->get('/shop')
            ->assertOk()
            ->assertSee($visible->name)
            ->assertDontSee($hidden->name);
    }

    public function test_a_parent_category_filter_includes_child_products(): void
    {
        $parent = $this->category('ملابس');
        $child = $this->category('تيشيرتات', $parent);

        [$inChild] = $this->product(['name' => 'تيشيرت قطن', 'category_id' => $child->id]);

        $this->get('/shop?category='.$parent->id)
            ->assertOk()
            ->assertSee($inChild->name);
    }

    public function test_search_matches_the_name(): void
    {
        [$match] = $this->product(['name' => 'سنيكرز رياضي']);
        [$other] = $this->product(['name' => 'شنطة كتف']);

        $this->get('/shop?q=سنيكرز')
            ->assertOk()
            ->assertSee($match->name)
            ->assertDontSee($other->name);
    }

    public function test_the_product_page_shows_its_variants(): void
    {
        [$product, $variants] = $this->product([], [['stock' => 4], ['stock' => 0]]);

        $this->get('/product/'.$product->slug)
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee($variants[0]->sku);
    }

    public function test_an_inactive_product_is_not_reachable(): void
    {
        [$product] = $this->product(['is_active' => false]);

        $this->get('/product/'.$product->slug)->assertNotFound();
    }
}
