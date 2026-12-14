@extends('layouts.storefront')

@section('title', __('souq.account.order_details'))

@section('content')
    <div class="mx-auto max-w-2xl">
        <div class="card space-y-4 text-center">
            <span class="chip mx-auto bg-emerald-50 text-emerald-700">{{ $order->statusLabel() }}</span>
            <h1 class="text-xl font-bold text-stone-900">{{ __('souq.messages.order_placed') }}</h1>
            <p class="text-sm text-stone-500">{{ __('souq.account.order_number') }}: <b class="text-stone-900">{{ $order->number }}</b></p>

            <ul class="space-y-2 text-start text-sm">
                @foreach ($order->items as $item)
                    <li class="flex items-center justify-between gap-2 border-b border-stone-100 pb-2">
                        <span class="min-w-0">
                            <span class="block truncate text-stone-700">{{ $item->name }}</span>
                            <span class="block text-xs text-stone-500">{{ $item->sku }} × {{ $item->quantity }}</span>
                        </span>
                        <x-money :amount="$item->line_total" class="font-semibold" />
                    </li>
                @endforeach
            </ul>

            <div class="flex items-center justify-between text-base">
                <span class="font-semibold">{{ __('souq.cart.total') }}</span>
                <x-money :amount="$order->total" :currency="$order->currency" class="font-black text-brand-800" />
            </div>

            <div class="flex flex-wrap justify-center gap-2">
                <a href="{{ route('shop') }}" class="btn-primary">{{ __('souq.actions.continue_shopping') }}</a>
                @auth
                    <a href="{{ route('account.orders') }}" class="btn-ghost">{{ __('souq.account.orders') }}</a>
                @endauth
            </div>
        </div>
    </div>
@endsection
