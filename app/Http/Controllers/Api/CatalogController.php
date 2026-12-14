<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Support\ApiPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function products(Request $request): JsonResponse
    {
        $query = Product::active()->with(['images', 'variants.attributeValues', 'category']);

        if ($category = $request->integer('category')) {
            $ids = Category::find($category)?->subtreeIds() ?? [$category];
            $query->whereIn('category_id', $ids);
        }

        $query->search($request->query('q'));

        if ($max = $request->input('max_price')) {
            $query->where('price', '<=', (float) $max);
        }

        $products = $query->orderBy(match ($request->query('sort')) {
            'price_asc' => 'price',
            'price_desc' => 'price',
            default => 'created_at',
        }, $request->query('sort') === 'price_asc' ? 'asc' : 'desc')
            ->paginate(min(50, max(1, $request->integer('per_page', 20))));

        return response()->json([
            'data' => collect($products->items())->map(fn (Product $product) => ApiPresenter::product($product))->all(),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'total' => $products->total(),
            ],
        ]);
    }

    public function product(string $slug): JsonResponse
    {
        $product = Product::active()
            ->with(['images', 'variants.attributeValues', 'category'])
            ->where('slug', $slug)
            ->firstOrFail();

        return response()->json(['data' => ApiPresenter::product($product)]);
    }

    public function categories(): JsonResponse
    {
        return response()->json([
            'data' => Category::active()->roots()->with('children')->get()->map(fn (Category $category) => [
                'id' => $category->id,
                'name' => $category->label(),
                'slug' => $category->slug,
                'children' => $category->children->map(fn (Category $child) => [
                    'id' => $child->id,
                    'name' => $child->label(),
                    'slug' => $child->slug,
                ])->all(),
            ])->all(),
        ]);
    }
}
