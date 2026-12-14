<?php

namespace Database\Seeders;

use App\Models\Attribute;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\ShippingZone;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Demo catalogue for a fresh clone. Everything here is invented: prices,
 * customers and images are placeholders, no real person or payment.
 */
class StoreSeeder extends Seeder
{
    public function run(): void
    {
        if (Product::query()->exists()) {
            return;
        }

        $admin = User::firstOrCreate(
            ['email' => 'admin@souq.test'],
            ['name' => 'مدير المتجر', 'password' => Hash::make('password'), 'role' => User::ROLE_ADMIN],
        );

        User::firstOrCreate(
            ['email' => 'demo@souq.test'],
            ['name' => 'عميل تجريبي', 'password' => Hash::make('password'), 'role' => User::ROLE_CUSTOMER, 'phone' => '01000000000'],
        );

        $categories = $this->categories();
        $attributes = $this->attributes();

        $this->products($categories, $attributes);
        $this->coupons();
        $this->shipping();

        $this->command?->info('Admin: admin@souq.test / password — Customer: demo@souq.test / password');
    }

    private function categories(): array
    {
        $tree = [
            ['ملابس', 'Clothing', ['تيشيرتات', 'بناطيل']],
            ['أحذية', 'Shoes', ['سنيكرز', 'صندل']],
            ['إكسسوارات', 'Accessories', ['شنط', 'ساعات']],
            ['إلكترونيات', 'Electronics', ['سماعات', 'شواحن']],
        ];

        $map = [];
        $position = 0;

        foreach ($tree as [$name, $nameEn, $children]) {
            $parent = Category::create([
                'name' => $name,
                'name_en' => $nameEn,
                'slug' => Str::slug($nameEn).'-'.Str::lower(Str::random(3)),
                'is_active' => true,
                'position' => $position++,
            ]);

            $map[$name] = $parent;

            foreach ($children as $index => $child) {
                $map[$child] = Category::create([
                    'parent_id' => $parent->id,
                    'name' => $child,
                    'name_en' => $child,
                    'slug' => Str::slug($nameEn).'-'.$index.'-'.Str::lower(Str::random(3)),
                    'is_active' => true,
                    'position' => $index,
                ]);
            }
        }

        return $map;
    }

    private function attributes(): array
    {
        $color = Attribute::create(['name' => 'اللون', 'name_en' => 'Color', 'slug' => 'color', 'position' => 0]);
        $size = Attribute::create(['name' => 'المقاس', 'name_en' => 'Size', 'slug' => 'size', 'position' => 1]);

        $colors = [
            ['أسود', 'Black', '#111827'], ['أبيض', 'White', '#f8fafc'],
            ['أحمر', 'Red', '#dc2626'], ['أزرق', 'Blue', '#1d4ed8'],
        ];

        $sizes = [['S', 'S'], ['M', 'M'], ['L', 'L'], ['XL', 'XL'], ['42', '42'], ['43', '43']];

        $values = ['color' => [], 'size' => []];

        foreach ($colors as $index => [$value, $valueEn, $hex]) {
            $values['color'][] = $color->values()->create([
                'value' => $value, 'value_en' => $valueEn, 'hex' => $hex, 'position' => $index,
            ]);
        }

        foreach ($sizes as $index => [$value, $valueEn]) {
            $values['size'][] = $size->values()->create([
                'value' => $value, 'value_en' => $valueEn, 'position' => $index,
            ]);
        }

        return $values;
    }

    private function products(array $categories, array $attributes): void
    {
        $catalogue = [
            ['تيشيرت قطن أساسي', 'Basic Cotton Tee', 'تيشيرتات', 349, 449, ['S', 'M', 'L', 'XL']],
            ['تيشيرت أوفرسايز', 'Oversized Tee', 'تيشيرتات', 429, null, ['M', 'L', 'XL']],
            ['بنطلون جينز مستقيم', 'Straight Jeans', 'بناطيل', 899, 1099, ['M', 'L']],
            ['بنطلون كارجو', 'Cargo Pants', 'بناطيل', 749, null, ['M', 'L', 'XL']],
            ['سنيكرز يومي', 'Everyday Sneakers', 'سنيكرز', 1299, 1599, ['42', '43']],
            ['سنيكرز رياضي', 'Sport Sneakers', 'سنيكرز', 1499, null, ['42', '43']],
            ['صندل جلد', 'Leather Sandals', 'صندل', 649, null, ['42', '43']],
            ['شنطة كتف', 'Shoulder Bag', 'شنط', 899, 1099, ['M']],
            ['شنطة لابتوب', 'Laptop Bag', 'شنط', 1199, null, ['M']],
            ['ساعة كلاسيك', 'Classic Watch', 'ساعات', 1899, 2299, ['M']],
            ['ساعة رياضية', 'Sport Watch', 'ساعات', 1599, null, ['M']],
            ['سماعات بلوتوث', 'Bluetooth Earbuds', 'سماعات', 999, 1299, ['M']],
            ['سماعة أوفر إير', 'Over-ear Headphones', 'سماعات', 1799, null, ['M']],
            ['شاحن سريع 30 وات', '30W Fast Charger', 'شواحن', 349, null, ['M']],
            ['باور بانك 10000', '10000mAh Power Bank', 'شواحن', 599, 749, ['M']],
            ['تيشيرت بولو', 'Polo Shirt', 'تيشيرتات', 499, null, ['M', 'L']],
        ];

        $colors = $attributes['color'];
        $image = 1;

        foreach ($catalogue as $index => [$name, $nameEn, $category, $price, $compare, $sizes]) {
            $product = Product::create([
                'category_id' => $categories[$category]->id,
                'name' => $name,
                'name_en' => $nameEn,
                'slug' => Str::slug($nameEn).'-'.$index,
                'sku' => 'SQ-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
                'description' => $name.' — خامة مريحة وتشطيب نظيف، مناسب للاستخدام اليومي.',
                'description_en' => $nameEn.' — comfortable material with a clean finish for everyday use.',
                'price' => $price,
                'compare_at_price' => $compare,
                'currency' => 'EGP',
                'tax_rate' => 14,
                'is_active' => true,
                'is_featured' => $index < 6,
            ]);

            $product->images()->create(['path' => 'images/demo/p'.(($image++ % 16) + 1).'.jpg', 'position' => 0]);
            $product->images()->create(['path' => 'images/demo/p'.(($image++ % 16) + 1).'.jpg', 'position' => 1]);

            $color = $colors[$index % count($colors)];
            $product->attributeValues()->sync([$color->id]);

            foreach ($sizes as $position => $size) {
                $sizeValue = collect($attributes['size'])->firstWhere('value', $size);

                $variant = $product->variants()->create([
                    'sku' => $product->sku.'-'.strtoupper($size),
                    'name' => $color->value.' / '.$size,
                    'price' => null,
                    'stock' => $index % 4 === 0 && $position === 0 ? 0 : 8 + $position * 3,
                    'is_active' => true,
                    'position' => $position,
                ]);

                $variant->attributeValues()->sync(array_filter([$color->id, $sizeValue?->id]));
            }
        }
    }

    private function coupons(): void
    {
        Coupon::create([
            'code' => 'WELCOME10', 'type' => Coupon::TYPE_PERCENT, 'value' => 10,
            'min_subtotal' => 500, 'max_discount' => 200, 'usage_limit' => 100, 'is_active' => true,
        ]);

        Coupon::create([
            'code' => 'SAVE100', 'type' => Coupon::TYPE_FIXED, 'value' => 100,
            'min_subtotal' => 800, 'usage_limit' => 50, 'is_active' => true,
        ]);
    }

    private function shipping(): void
    {
        ShippingZone::create(['name' => 'القاهرة والجيزة', 'name_en' => 'Cairo & Giza', 'city' => 'القاهرة', 'cost' => 50, 'free_over' => 1500, 'min_days' => 1, 'max_days' => 2, 'is_active' => true]);
        ShippingZone::create(['name' => 'الإسكندرية', 'name_en' => 'Alexandria', 'city' => 'الإسكندرية', 'cost' => 70, 'free_over' => 2000, 'min_days' => 2, 'max_days' => 4, 'is_active' => true]);
        ShippingZone::create(['name' => 'باقي المحافظات', 'name_en' => 'Other governorates', 'city' => null, 'cost' => 90, 'free_over' => 2500, 'min_days' => 3, 'max_days' => 6, 'is_active' => true]);
    }
}
