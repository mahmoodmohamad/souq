@extends('layouts.storefront')

@section('title', __('souq.checkout.title'))

@section('content')
    <h1 class="mb-4 text-2xl font-bold text-stone-900">{{ __('souq.checkout.title') }}</h1>

    <form method="POST" action="{{ route('checkout.store') }}" class="grid gap-5 lg:grid-cols-[1fr_340px]">
        @csrf

        <div class="space-y-4">
            <section class="card space-y-3">
                <h2 class="text-sm font-bold text-stone-900">{{ __('souq.checkout.contact') }}</h2>
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-field name="customer_name" :label="__('souq.checkout.name')">
                        <x-input name="customer_name" :value="auth()->user()?->name" required autofocus />
                    </x-field>
                    <x-field name="email" :label="__('souq.checkout.email')">
                        <x-input name="email" type="email" :value="auth()->user()?->email" required />
                    </x-field>
                    <x-field name="phone" :label="__('souq.checkout.phone')">
                        <x-input name="phone" :value="auth()->user()?->phone" required />
                    </x-field>
                </div>
            </section>

            <section class="card space-y-3">
                <h2 class="text-sm font-bold text-stone-900">{{ __('souq.checkout.shipping_address') }}</h2>
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-field name="address" :label="__('souq.checkout.address')" class="sm:col-span-2">
                        <x-input name="address" required />
                    </x-field>
                    <x-field name="city" :label="__('souq.checkout.city')">
                        <x-input name="city" required />
                    </x-field>
                    <x-field name="shipping_zone_id" :label="__('souq.checkout.zone')">
                        <x-select name="shipping_zone_id" :selected="$zone?->id"
                                  :options="$zones->mapWithKeys(fn ($z) => [$z->id => $z->label().' — '.\App\Support\Money::format($z->cost)])->all()" />
                    </x-field>
                    <x-field name="notes" :label="__('souq.checkout.notes')" class="sm:col-span-2">
                        <x-textarea name="notes" rows="2" />
                    </x-field>
                </div>
            </section>
        </div>

        <aside class="card h-fit space-y-3">
            <h2 class="text-sm font-bold text-stone-900">{{ __('souq.checkout.summary') }}</h2>
            <ul class="space-y-2 text-sm">
                @foreach ($pricing['lines'] as $line)
                    <li class="flex items-start justify-between gap-2">
                        <span class="min-w-0">
                            <span class="block truncate text-stone-700">{{ $line['name'] }}</span>
                            <span class="block text-xs text-stone-500">{{ $line['variant'] }} × {{ $line['quantity'] }}</span>
                        </span>
                        <x-money :amount="$line['line_total']" class="shrink-0 font-semibold" />
                    </li>
                @endforeach
            </ul>

            <dl class="space-y-1.5 border-t border-stone-100 pt-3 text-sm">
                <div class="flex justify-between"><dt class="text-stone-500">{{ __('souq.cart.subtotal') }}</dt><dd><x-money :amount="$pricing['subtotal']" /></dd></div>
                @if ($pricing['discount'] > 0)
                    <div class="flex justify-between text-emerald-700"><dt>{{ __('souq.cart.discount') }}</dt><dd>-<x-money :amount="$pricing['discount']" /></dd></div>
                @endif
                <div class="flex justify-between"><dt class="text-stone-500">{{ __('souq.cart.shipping') }}</dt><dd><x-money :amount="$pricing['shipping']" /></dd></div>
                <div class="flex justify-between"><dt class="text-stone-500">{{ __('souq.cart.tax') }}</dt><dd><x-money :amount="$pricing['tax']" /></dd></div>
                <div class="flex justify-between border-t border-stone-100 pt-2 text-base"><dt class="font-semibold">{{ __('souq.cart.total') }}</dt><dd><x-money :amount="$pricing['total']" class="font-black text-brand-800" /></dd></div>
            </dl>

            <input type="hidden" name="coupon_code" value="{{ $cart->coupon_code }}">

            <button type="submit" class="btn-primary w-full">{{ __('souq.checkout.place_order') }}</button>
            <p class="text-center text-xs text-stone-500">{{ __('souq.checkout.payment') }}: {{ config('souq.payment.default') }}</p>
        </aside>
    </form>
@endsection
