@props(['product'])

@php($image = $product->coverImage())
<a href="{{ route('product.show', $product->slug) }}" class="group flex flex-col overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-stone-200/70 transition hover:ring-brand-300">
    <div class="relative aspect-square overflow-hidden bg-stone-100">
        @if ($image)
            <img src="{{ str_starts_with($image, 'http') ? $image : asset($image) }}" alt="{{ $product->label() }}"
                 class="h-full w-full object-cover transition duration-300 group-hover:scale-105" loading="lazy">
        @endif
        @if (! $product->inStock())
            <span class="absolute inset-x-0 bottom-0 bg-stone-900/80 py-1 text-center text-xs font-semibold text-white">{{ __('souq.product.out_of_stock') }}</span>
        @endif
    </div>
    <div class="flex flex-1 flex-col gap-1 p-3">
        <p class="text-xs text-stone-500">{{ $product->category?->label() }}</p>
        <h3 class="line-clamp-2 text-sm font-semibold text-stone-800 group-hover:text-brand-700">{{ $product->label() }}</h3>
        <div class="mt-auto flex items-center gap-2 pt-2">
            <x-money :amount="$product->priceFrom()" :currency="$product->currency" class="text-sm font-bold text-stone-900" />
            @if ($product->compare_at_price && (float) $product->compare_at_price > (float) $product->price)
                <span class="text-xs text-stone-400 line-through"><x-money :amount="$product->compare_at_price" :currency="$product->currency" /></span>
            @endif
        </div>
    </div>
</a>
