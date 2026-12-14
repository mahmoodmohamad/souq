@extends('layouts.storefront')

@section('title', __('souq.store'))

@section('content')
    <section class="overflow-hidden rounded-3xl bg-stone-900 text-white">
        <div class="grid gap-6 p-8 sm:grid-cols-2 sm:p-12">
            <div>
                <p class="chip bg-brand-500/20 text-brand-200">{{ __('souq.store') }}</p>
                <h1 class="mt-3 text-3xl font-black leading-tight sm:text-4xl">{{ __('souq.tagline') }}</h1>
                <p class="mt-3 max-w-md text-sm text-stone-300">
                    {{ __('souq.shop.results', ['count' => $latest->count() + $featured->count()]) }} —
                    {{ __('souq.shop.categories') }}: {{ $categories->count() }}
                </p>
                <div class="mt-6 flex flex-wrap gap-2">
                    <a href="{{ route('shop') }}" class="btn-primary">{{ __('souq.nav.shop') }}</a>
                    @foreach ($categories->take(2) as $category)
                        <a href="{{ route('shop', ['category' => $category->id]) }}" class="btn-ghost">{{ $category->label() }}</a>
                    @endforeach
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                @foreach ($featured->take(4) as $product)
                    <a href="{{ route('product.show', $product->slug) }}" class="overflow-hidden rounded-2xl bg-white/5 ring-1 ring-white/10">
                        @if ($product->coverImage())
                            <img src="{{ $product->coverImage() }}" alt="{{ $product->label() }}" class="aspect-square w-full object-cover">
                        @endif
                        <p class="truncate px-2 py-2 text-xs font-semibold">{{ $product->label() }}</p>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <section class="mt-8">
        <h2 class="mb-3 text-lg font-bold text-stone-900">{{ __('souq.shop.categories') }}</h2>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            @foreach ($categories as $category)
                <a href="{{ route('shop', ['category' => $category->id]) }}" class="card flex items-center justify-between py-4 hover:ring-brand-300">
                    <span class="text-sm font-semibold text-stone-800">{{ $category->label() }}</span>
                    <span class="text-xs text-stone-400">{{ $category->children->count() }}</span>
                </a>
            @endforeach
        </div>
    </section>

    <section class="mt-8">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-lg font-bold text-stone-900">{{ __('souq.shop.all') }}</h2>
            <a href="{{ route('shop') }}" class="text-sm font-semibold text-brand-700 hover:underline">{{ __('souq.actions.view') }}</a>
        </div>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
            @foreach ($latest as $product)
                <x-product-card :product="$product" />
            @endforeach
        </div>
    </section>
@endsection
