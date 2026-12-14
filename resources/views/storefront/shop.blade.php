@extends('layouts.storefront')

@section('title', __('souq.nav.shop'))

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-stone-900">{{ __('souq.shop.all') }}</h1>
            <p class="text-sm text-stone-500">{{ __('souq.shop.results', ['count' => $products->total()]) }}</p>
        </div>
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('souq.shop.search_placeholder') }}" class="field-input py-2 text-sm">
            <select name="sort" class="field-input py-2 text-sm" onchange="this.form.submit()">
                <option value="newest" @selected(request('sort') === 'newest')>{{ __('souq.shop.sort_newest') }}</option>
                <option value="price_asc" @selected(request('sort') === 'price_asc')>{{ __('souq.shop.sort_price_asc') }}</option>
                <option value="price_desc" @selected(request('sort') === 'price_desc')>{{ __('souq.shop.sort_price_desc') }}</option>
            </select>
            <button class="btn-primary py-2 text-xs">{{ __('souq.actions.search') }}</button>
        </form>
    </div>

    <div class="grid gap-5 lg:grid-cols-[240px_1fr]">
        <aside class="card h-fit space-y-4">
            <div>
                <p class="mb-2 text-sm font-semibold text-stone-800">{{ __('souq.shop.categories') }}</p>
                <ul class="space-y-1 text-sm">
                    <li><a href="{{ route('shop') }}" @class(['block rounded-lg px-2 py-1', 'bg-brand-50 font-semibold text-brand-800' => ! $activeCategory, 'text-stone-600 hover:bg-stone-50' => (bool) $activeCategory])>{{ __('souq.shop.all') }}</a></li>
                    @foreach ($categories as $category)
                        <li>
                            <a href="{{ route('shop', ['category' => $category->id]) }}"
                               @class(['block rounded-lg px-2 py-1', 'bg-brand-50 font-semibold text-brand-800' => $activeCategory === $category->id, 'text-stone-600 hover:bg-stone-50' => $activeCategory !== $category->id])>
                                {{ $category->label() }}
                            </a>
                            @if ($category->children->isNotEmpty())
                                <ul class="ms-3 mt-1 space-y-1 border-s border-stone-100 ps-2 text-xs text-stone-500">
                                    @foreach ($category->children as $child)
                                        <li><a href="{{ route('shop', ['category' => $child->id]) }}" class="hover:text-brand-700">{{ $child->label() }}</a></li>
                                    @endforeach
                                </ul>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>

            <form method="GET" class="space-y-3 border-t border-stone-100 pt-3">
                <input type="hidden" name="category" value="{{ $activeCategory }}">
                <input type="hidden" name="q" value="{{ request('q') }}">
                <p class="text-sm font-semibold text-stone-800">{{ __('souq.shop.price') }}</p>
                <div class="flex items-center gap-2">
                    <input type="number" name="min_price" value="{{ request('min_price') }}" placeholder="{{ __('souq.shop.from') }}" class="field-input py-1.5 text-xs">
                    <input type="number" name="max_price" value="{{ request('max_price') }}" placeholder="{{ __('souq.shop.to') }}" class="field-input py-1.5 text-xs">
                </div>
                @foreach ($attributes as $attribute)
                    <div>
                        <p class="mb-1 text-xs font-semibold text-stone-600">{{ $attribute->label() }}</p>
                        <div class="flex flex-wrap gap-1">
                            @foreach ($attribute->values as $value)
                                <label class="chip cursor-pointer bg-stone-100 text-stone-700">
                                    <input type="checkbox" name="attr[]" value="{{ $value->id }}" @checked(in_array($value->id, $selectedValues, true)) class="h-3 w-3 rounded border-stone-300 text-brand-700">
                                    {{ $value->label() }}
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
                <button class="btn-ghost w-full py-2 text-xs">{{ __('souq.actions.filter') }}</button>
            </form>
        </aside>

        <div>
            @if ($products->isEmpty())
                <div class="card text-center">
                    <p class="text-sm font-semibold text-stone-800">{{ __('souq.shop.no_results') }}</p>
                    <p class="mt-1 text-xs text-stone-500">{{ __('souq.shop.no_results_hint') }}</p>
                </div>
            @else
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    @foreach ($products as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
                <div class="mt-5">{{ $products->links() }}</div>
            @endif
        </div>
    </div>
@endsection
