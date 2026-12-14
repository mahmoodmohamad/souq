<?php

namespace App\Http\Controllers;

use App\Models\Attribute;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StorefrontController extends Controller
{
    public function home(): View
    {
        return view('storefront.home', [
            'featured' => Product::active()->where('is_featured', true)->with(['images', 'variants', 'category'])->limit(8)->get(),
            'latest' => Product::active()->with(['images', 'variants', 'category'])->latest()->limit(8)->get(),
            'categories' => Category::active()->roots()->with('children')->get(),
        ]);
    }

    public function shop(Request $request): View
    {
        $query = Product::active()->with(['images', 'variants', 'category']);

        if ($category = $request->integer('category')) {
            $ids = Category::find($category)?->subtreeIds() ?? [$category];
            $query->whereIn('category_id', $ids);
        }

        $query->search($request->query('q'));

        if ($min = $request->input('min_price')) {
            $query->where('price', '>=', (float) $min);
        }

        if ($max = $request->input('max_price')) {
            $query->where('price', '<=', (float) $max);
        }

        $valueIds = collect($request->input('attr', []))->filter()->map(fn ($id) => (int) $id);

        if ($valueIds->isNotEmpty()) {
            $query->whereHas('attributeValues', fn ($inner) => $inner->whereIn('attribute_values.id', $valueIds));
        }

        $query->orderBy(match ($request->query('sort')) {
            'price_asc' => 'price',
            'price_desc' => 'price',
            default => 'created_at',
        }, $request->query('sort') === 'price_asc' ? 'asc' : 'desc');

        return view('storefront.shop', [
            'products' => $query->paginate(12)->withQueryString(),
            'categories' => Category::active()->roots()->with('children')->get(),
            'attributes' => Attribute::with('values')->orderBy('position')->get(),
            'activeCategory' => $request->integer('category') ?: null,
            'selectedValues' => $valueIds->all(),
        ]);
    }

    public function product(Product $product): View
    {
        abort_unless($product->is_active, 404);

        $product->load(['images', 'variants.attributeValues', 'category', 'attributeValues.attribute']);

        return view('storefront.product', [
            'product' => $product,
            'related' => Product::active()
                ->where('category_id', $product->category_id)
                ->whereKeyNot($product->getKey())
                ->with(['images', 'variants'])
                ->limit(4)
                ->get(),
        ]);
    }
}
