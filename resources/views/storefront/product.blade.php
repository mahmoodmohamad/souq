@extends('layouts.storefront')

@section('title', $product->label())

@section('content')
    <nav class="mb-3 flex flex-wrap items-center gap-1 text-xs text-stone-500">
        <a href="{{ route('home') }}" class="hover:text-brand-700">{{ __('souq.nav.home') }}</a>
        @if ($product->category)
            @foreach ($product->category->trail() as $crumb)
                <span>/</span>
                <a href="{{ route('shop', ['category' => $crumb->id]) }}" class="hover:text-brand-700">{{ $crumb->label() }}</a>
            @endforeach
        @endif
    </nav>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="space-y-2">
            @php($cover = $product->coverImage())
            <div class="overflow-hidden rounded-2xl bg-stone-100">
                @if ($cover)
                    <img src="{{ str_starts_with($cover, 'http') ? $cover : asset($cover) }}" alt="{{ $product->label() }}" class="aspect-square w-full object-cover">
                @endif
            </div>
            @if ($product->images->count() > 1)
                <div class="flex gap-2">
                    @foreach ($product->images->skip(1)->take(4) as $image)
                        <img src="{{ str_starts_with($image->path, 'http') ? $image->path : asset($image->path) }}" alt="" class="h-16 w-16 rounded-lg object-cover ring-1 ring-stone-200">
                    @endforeach
                </div>
            @endif
        </div>

        <div>
            <h1 class="text-2xl font-bold text-stone-900">{{ $product->label() }}</h1>
            <p class="mt-1 text-xs text-stone-500">{{ __('souq.product.sku') }}: {{ $product->sku }}</p>

            <div class="mt-3 flex items-center gap-3">
                <x-money :amount="$product->priceFrom()" :currency="$product->currency" class="text-2xl font-black text-stone-900" />
                @if ($product->compare_at_price && (float) $product->compare_at_price > (float) $product->price)
                    <span class="text-sm text-stone-400 line-through"><x-money :amount="$product->compare_at_price" :currency="$product->currency" /></span>
                @endif
                <span class="chip {{ $product->inStock() ? 'bg-emerald-50 text-emerald-700' : 'bg-stone-100 text-stone-500' }}">
                    {{ $product->inStock() ? __('souq.product.in_stock') : __('souq.product.out_of_stock') }}
                </span>
            </div>

            <form method="POST" action="{{ route('cart.add') }}" class="mt-5 space-y-3" x-data="{ variant: {{ $product->variants->firstWhere('is_active', true)?->id ?? 'null' }} }">
                @csrf

                <div>
                    <p class="mb-2 text-sm font-semibold text-stone-800">{{ __('souq.product.choose_variant') }}</p>
                    <div class="space-y-2">
                        @foreach ($product->variants as $variant)
                            <label @class(['flex cursor-pointer items-center justify-between gap-3 rounded-xl border p-3 text-sm', 'border-brand-500 bg-brand-50' => false, 'border-stone-200' => true])>
                                <span class="flex items-center gap-3">
                                    <input type="radio" name="variant_id" value="{{ $variant->id }}" x-model="variant"
                                           @disabled(! $variant->is_active || $variant->stock < 1) class="h-4 w-4 text-brand-700">
                                    <span>
                                        <span class="block font-semibold text-stone-800">{{ $variant->label() }}</span>
                                        <span class="block text-xs text-stone-500">{{ $variant->sku }}</span>
                                    </span>
                                </span>
                                <span class="text-end">
                                    <x-money :amount="$variant->effectivePrice()" :currency="$product->currency" class="block text-sm font-bold" />
                                    <span class="block text-xs text-stone-500">{{ __('souq.product.stock_left', ['count' => $variant->stock]) }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="flex items-end gap-2">
                    <div class="w-24">
                        <label for="quantity" class="field-label">{{ __('souq.product.quantity') }}</label>
                        <input id="quantity" name="quantity" type="number" value="1" min="1" max="99" class="field-input">
                    </div>
                    <button class="btn-primary flex-1" @disabled(! $product->inStock())>{{ __('souq.actions.add_to_cart') }}</button>
                </div>
            </form>

            @if ($product->descriptionText())
                <div class="mt-6 border-t border-stone-200 pt-4">
                    <h2 class="mb-2 text-sm font-bold text-stone-900">{{ __('souq.product.description') }}</h2>
                    <p class="whitespace-pre-line text-sm leading-7 text-stone-600">{{ $product->descriptionText() }}</p>
                </div>
            @endif
        </div>
    </div>

    @if ($related->isNotEmpty())
        <section class="mt-10">
            <h2 class="mb-3 text-lg font-bold text-stone-900">{{ __('souq.product.related') }}</h2>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                @foreach ($related as $item)
                    <x-product-card :product="$item" />
                @endforeach
            </div>
        </section>
    @endif
@endsection
