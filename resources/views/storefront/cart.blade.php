@extends('layouts.storefront')

@section('title', __('souq.cart.title'))

@section('content')
    <h1 class="mb-4 text-2xl font-bold text-stone-900">{{ __('souq.cart.title') }}</h1>

    @if (! $cart || $cart->isEmpty())
        <div class="card text-center">
            <p class="text-sm font-semibold text-stone-800">{{ __('souq.cart.empty') }}</p>
            <p class="mt-1 text-xs text-stone-500">{{ __('souq.cart.empty_hint') }}</p>
            <a href="{{ route('shop') }}" class="btn-primary mt-4">{{ __('souq.actions.continue_shopping') }}</a>
        </div>
    @else
        <div class="grid gap-5 lg:grid-cols-[1fr_320px]">
            <div class="space-y-3">
                @foreach ($pricing['lines'] as $line)
                    <div class="card flex flex-wrap items-center gap-3 py-3">
                        @if ($line['image'])
                            <img src="{{ str_starts_with($line['image'], 'http') ? $line['image'] : asset($line['image']) }}" alt="" class="h-16 w-16 rounded-xl object-cover">
                        @endif
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-stone-800">{{ $line['name'] }}</p>
                            <p class="text-xs text-stone-500">{{ $line['variant'] }} · {{ $line['sku'] }}</p>
                        </div>
                        <form method="POST" action="{{ route('cart.update', $line['item_id']) }}" class="flex items-center gap-1">
                            @csrf
                            @method('PATCH')
                            <input type="number" name="quantity" value="{{ $line['quantity'] }}" min="0" max="99" class="field-input w-16 py-1 text-center text-xs">
                            <button class="text-xs font-semibold text-stone-500 hover:text-brand-700">{{ __('souq.actions.update') }}</button>
                        </form>
                        <x-money :amount="$line['line_total']" class="w-24 text-end text-sm font-bold" />
                        <form method="POST" action="{{ route('cart.remove', $line['item_id']) }}">
                            @csrf
                            @method('DELETE')
                            <button class="text-xs font-semibold text-red-600 hover:underline">{{ __('souq.actions.remove') }}</button>
                        </form>
                    </div>
                @endforeach
            </div>

            <aside class="card h-fit space-y-3">
                <form method="POST" action="{{ route('cart.coupon') }}" class="space-y-2">
                    @csrf
                    <label for="coupon_code" class="field-label">{{ __('souq.cart.coupon') }}</label>
                    <div class="flex gap-2">
                        <input id="coupon_code" name="coupon_code" value="{{ $cart->coupon_code }}" class="field-input">
                        <button class="btn-ghost px-3 py-2 text-xs">{{ __('souq.actions.apply_coupon') }}</button>
                    </div>
                </form>

                <dl class="space-y-1.5 border-t border-stone-100 pt-3 text-sm">
                    <div class="flex justify-between"><dt class="text-stone-500">{{ __('souq.cart.subtotal') }}</dt><dd><x-money :amount="$pricing['subtotal']" class="font-semibold" /></dd></div>
                    @if ($pricing['discount'] > 0)
                        <div class="flex justify-between text-emerald-700"><dt>{{ __('souq.cart.discount') }}</dt><dd>-<x-money :amount="$pricing['discount']" class="font-semibold" /></dd></div>
                    @endif
                    <div class="flex justify-between"><dt class="text-stone-500">{{ __('souq.cart.tax') }}</dt><dd><x-money :amount="$pricing['tax']" /></dd></div>
                    <div class="flex justify-between border-t border-stone-100 pt-2 text-base"><dt class="font-semibold">{{ __('souq.cart.total') }}</dt><dd><x-money :amount="$pricing['total']" class="font-black text-brand-800" /></dd></div>
                </dl>

                <a href="{{ route('checkout.show') }}" class="btn-primary w-full">{{ __('souq.actions.checkout') }}</a>
                <a href="{{ route('shop') }}" class="btn-ghost w-full">{{ __('souq.actions.continue_shopping') }}</a>
            </aside>
        </div>
    @endif
@endsection
