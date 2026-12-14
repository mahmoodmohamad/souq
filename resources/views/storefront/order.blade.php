@extends('layouts.storefront')

@section('title', $order->number)

@section('content')
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-2xl font-bold text-stone-900">{{ __('souq.account.order_details') }} · {{ $order->number }}</h1>
        <x-status-badge :status="$order->status" />
    </div>

    <div class="grid gap-4 lg:grid-cols-[1fr_320px]">
        <div class="card">
            <ul class="divide-y divide-stone-100 text-sm">
                @foreach ($order->items as $item)
                    <li class="flex items-center justify-between gap-2 py-2">
                        <span class="min-w-0">
                            <span class="block truncate text-stone-800">{{ $item->name }}</span>
                            <span class="block text-xs text-stone-500">{{ $item->sku }} × {{ $item->quantity }}</span>
                        </span>
                        <x-money :amount="$item->line_total" class="font-semibold" />
                    </li>
                @endforeach
            </ul>

            <dl class="mt-4 space-y-1.5 border-t border-stone-100 pt-3 text-sm">
                <div class="flex justify-between"><dt class="text-stone-500">{{ __('souq.cart.subtotal') }}</dt><dd><x-money :amount="$order->subtotal" /></dd></div>
                <div class="flex justify-between"><dt class="text-stone-500">{{ __('souq.cart.discount') }}</dt><dd>-<x-money :amount="$order->discount" /></dd></div>
                <div class="flex justify-between"><dt class="text-stone-500">{{ __('souq.cart.shipping') }}</dt><dd><x-money :amount="$order->shipping" /></dd></div>
                <div class="flex justify-between text-base"><dt class="font-semibold">{{ __('souq.cart.total') }}</dt><dd><x-money :amount="$order->total" :currency="$order->currency" class="font-black text-brand-800" /></dd></div>
            </dl>
        </div>

        <aside class="space-y-4">
            <div class="card text-sm">
                <h2 class="mb-2 text-sm font-bold text-stone-900">{{ __('souq.account.history') }}</h2>
                <ol class="space-y-2">
                    @foreach ($order->history as $entry)
                        <li class="border-s-2 border-brand-200 ps-3">
                            <p class="text-xs font-semibold text-stone-800">{{ __('souq.statuses.'.$entry->to_status) }}</p>
                            <p class="text-xs text-stone-500">{{ $entry->created_at->translatedFormat('j M Y — g:i A') }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>

            <div class="card text-sm">
                <h2 class="mb-2 text-sm font-bold text-stone-900">{{ __('souq.checkout.shipping_address') }}</h2>
                <p class="text-stone-600">{{ $order->customer_name }}<br>{{ $order->address }}<br>{{ $order->city }}<br>{{ $order->phone }}</p>
            </div>
        </aside>
    </div>
@endsection
