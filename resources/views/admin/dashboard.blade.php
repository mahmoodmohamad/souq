@extends('layouts.admin')

@section('title', __('souq.admin.dashboard'))

@section('content')
    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <div class="card"><p class="text-xs text-stone-500">{{ __('souq.admin.revenue') }}</p><p class="mt-2 text-2xl font-black"><x-money :amount="$revenue" /></p></div>
        <div class="card"><p class="text-xs text-stone-500">{{ __('souq.admin.orders_count') }}</p><p class="mt-2 text-2xl font-black">{{ $ordersCount }}</p></div>
        <div class="card"><p class="text-xs text-stone-500">{{ __('souq.admin.pending_orders') }}</p><p class="mt-2 text-2xl font-black text-amber-600">{{ $pendingCount }}</p></div>
        <div class="card"><p class="text-xs text-stone-500">{{ __('souq.admin.low_stock') }}</p><p class="mt-2 text-2xl font-black text-red-600">{{ $lowStock->count() }}</p></div>
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <div class="card">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="text-sm font-bold">{{ __('souq.admin.orders') }}</h2>
                <a href="{{ route('admin.orders.index') }}" class="text-xs font-semibold text-brand-700 hover:underline">{{ __('souq.actions.view') }}</a>
            </div>
            <ul class="divide-y divide-stone-100 text-sm">
                @foreach ($recentOrders as $order)
                    <li class="flex items-center justify-between gap-2 py-2">
                        <a href="{{ route('admin.orders.show', $order) }}" class="font-semibold text-brand-700 hover:underline">{{ $order->number }}</a>
                        <span class="text-xs text-stone-500">{{ $order->customer_name }}</span>
                        <x-money :amount="$order->total" class="text-xs font-semibold" />
                        <x-status-badge :status="$order->status" />
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="card">
            <h2 class="mb-3 text-sm font-bold">{{ __('souq.admin.low_stock') }}</h2>
            <ul class="divide-y divide-stone-100 text-sm">
                @foreach ($lowStock as $variant)
                    <li class="flex items-center justify-between gap-2 py-2">
                        <span class="min-w-0 truncate">{{ $variant->product?->label() }} — {{ $variant->label() }}</span>
                        <span @class(['chip', 'bg-red-50 text-red-700' => $variant->stock < 3, 'bg-amber-50 text-amber-700' => $variant->stock >= 3])>{{ $variant->stock }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
@endsection
