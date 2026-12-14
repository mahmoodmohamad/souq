<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.products.index', [
            'products' => Product::with(['category', 'variants', 'images'])
                ->search($request->query('q'))
                ->latest()
                ->paginate(15)
                ->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('admin.products.form', [
            'product' => new Product(['is_active' => true, 'tax_rate' => config('souq.tax_rate'), 'currency' => config('souq.currency')]),
            'categories' => Category::orderBy('name')->get(),
            'attributeValues' => AttributeValue::with('attribute')->get(),
            'imagesText' => '',
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = Product::create($this->attributes($request));

        $this->syncVariants($product, $request->input('variants', []));
        $this->syncImages($product, (string) $request->input('images_text', ''));
        $product->attributeValues()->sync($request->input('attribute_value_ids', []));

        return redirect()->route('admin.products.index')->with('status', __('souq.messages.saved'));
    }

    public function edit(Product $product): View
    {
        $product->load(['variants.attributeValues', 'images']);

        return view('admin.products.form', [
            'product' => $product,
            'categories' => Category::orderBy('name')->get(),
            'attributeValues' => AttributeValue::with('attribute')->get(),
            'imagesText' => $product->images->pluck('path')->implode("\n"),
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $product->update($this->attributes($request, $product));

        $this->syncVariants($product, $request->input('variants', []));
        $this->syncImages($product, (string) $request->input('images_text', ''));
        $product->attributeValues()->sync($request->input('attribute_value_ids', []));

        return redirect()->route('admin.products.index')->with('status', __('souq.messages.saved'));
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return redirect()->route('admin.products.index')->with('status', __('souq.messages.deleted'));
    }

    private function attributes(ProductRequest $request, ?Product $product = null): array
    {
        $data = $request->validated();

        unset($data['variants'], $data['attribute_value_ids']);

        $data['slug'] = $data['slug'] ?? Str::slug($data['name']).'-'.Str::lower(Str::random(4));
        $data['currency'] = config('souq.currency');
        $data['tax_rate'] = $data['tax_rate'] ?? config('souq.tax_rate');

        return $data;
    }

    private function syncVariants(Product $product, array $variants): void
    {
        $kept = [];

        foreach ($variants as $row) {
            if (blank($row['sku'] ?? null)) {
                continue;
            }

            $variant = isset($row['id'])
                ? $product->variants()->whereKey($row['id'])->first()
                : null;

            $attributes = [
                'sku' => $row['sku'],
                'name' => $row['name'],
                'price' => $row['price'] ?? null,
                'stock' => (int) ($row['stock'] ?? 0),
                'is_active' => (bool) ($row['is_active'] ?? true),
            ];

            if ($variant) {
                $variant->update($attributes);
            } else {
                $variant = $product->variants()->create($attributes);
            }

            $kept[] = $variant->getKey();
        }

        $product->variants()->whereNotIn('id', $kept)->delete();
    }

    private function syncImages(Product $product, string $text): void
    {
        $paths = collect(preg_split('/\r?\n/', $text))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values();

        $product->images()->delete();

        foreach ($paths as $index => $path) {
            $product->images()->create(['path' => $path, 'position' => $index]);
        }
    }
}
