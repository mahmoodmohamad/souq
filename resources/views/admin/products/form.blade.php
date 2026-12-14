@extends('layouts.admin')

@section('title', $product->exists ? __('souq.actions.edit') : __('souq.admin.new_product'))

@section('content')
    <form method="POST" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}" class="space-y-4">
        @csrf
        @if ($product->exists) @method('PUT') @endif

        <div class="card grid gap-3 sm:grid-cols-2">
            <x-field name="name" label="الاسم"><x-input name="name" :value="$product->name" required /></x-field>
            <x-field name="name_en" label="Name (EN)"><x-input name="name_en" :value="$product->name_en" /></x-field>
            <x-field name="sku" label="SKU"><x-input name="sku" :value="$product->sku" required /></x-field>
            <x-field name="slug" label="Slug" hint="يتولد تلقائيًا لو سيبته فاضي"><x-input name="slug" :value="$product->slug" /></x-field>
            <x-field name="category_id" :label="__('souq.shop.categories')">
                <x-select name="category_id" :options="$categories->mapWithKeys(fn ($c) => [$c->id => $c->label()])->all()" :selected="$product->category_id" placeholder="—" />
            </x-field>
            <x-field name="price" :label="__('souq.shop.price')"><x-input name="price" type="number" step="0.01" :value="$product->price" required /></x-field>
            <x-field name="compare_at_price" label="السعر قبل الخصم"><x-input name="compare_at_price" type="number" step="0.01" :value="$product->compare_at_price" /></x-field>
            <x-field name="tax_rate" label="نسبة الضريبة %"><x-input name="tax_rate" type="number" step="0.01" :value="$product->tax_rate" /></x-field>
            <x-field name="description" label="الوصف" class="sm:col-span-2"><x-textarea name="description" :value="$product->description" rows="3" /></x-field>
            <x-field name="images_text" label="صور (رابط في كل سطر)" class="sm:col-span-2">
                <x-textarea name="images_text" :value="$imagesText" rows="3" />
            </x-field>
            <label class="flex items-center gap-2 text-sm text-stone-600">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active)) class="h-4 w-4 rounded border-stone-300 text-brand-700"> ظاهر في المتجر
            </label>
            <label class="flex items-center gap-2 text-sm text-stone-600">
                <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $product->is_featured)) class="h-4 w-4 rounded border-stone-300 text-brand-700"> منتج مميز
            </label>
        </div>

        <div class="card">
            <h2 class="mb-2 text-sm font-bold">{{ __('souq.admin.variants') }}</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="text-xs text-stone-500">
                        <tr>
                            <th class="px-2 py-1 text-start font-medium">SKU</th>
                            <th class="px-2 py-1 text-start font-medium">الاسم</th>
                            <th class="px-2 py-1 text-start font-medium">السعر</th>
                            <th class="px-2 py-1 text-start font-medium">المخزون</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php($variants = old('variants', $product->variants->map(fn ($v) => ['id' => $v->id, 'sku' => $v->sku, 'name' => $v->name, 'price' => $v->price, 'stock' => $v->stock])->all()))
                        @for ($i = 0; $i < max(3, count($variants)); $i++)
                            <tr>
                                <td class="px-2 py-1">
                                    <input type="hidden" name="variants[{{ $i }}][id]" value="{{ $variants[$i]['id'] ?? '' }}">
                                    <input name="variants[{{ $i }}][sku]" value="{{ $variants[$i]['sku'] ?? '' }}" class="field-input py-1 text-xs">
                                </td>
                                <td class="px-2 py-1"><input name="variants[{{ $i }}][name]" value="{{ $variants[$i]['name'] ?? '' }}" class="field-input py-1 text-xs"></td>
                                <td class="px-2 py-1"><input name="variants[{{ $i }}][price]" type="number" step="0.01" value="{{ $variants[$i]['price'] ?? '' }}" class="field-input py-1 text-xs"></td>
                                <td class="px-2 py-1"><input name="variants[{{ $i }}][stock]" type="number" value="{{ $variants[$i]['stock'] ?? 0 }}" class="field-input py-1 text-xs"></td>
                            </tr>
                        @endfor
                    </tbody>
                </table>
            </div>
            <p class="mt-2 text-xs text-stone-500">سيب SKU فاضي لأي صف مش مستخدم.</p>
        </div>

        <div class="flex gap-2">
            <button class="btn-primary">{{ __('souq.actions.save') }}</button>
            <a href="{{ route('admin.products.index') }}" class="btn-ghost">{{ __('souq.actions.back') }}</a>
        </div>
    </form>
@endsection
