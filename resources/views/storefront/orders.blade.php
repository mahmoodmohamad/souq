@extends('layouts.storefront')

@section('title', __('souq.account.orders'))

@section('content')
    <h1 class="mb-4 text-2xl font-bold text-stone-900">{{ __('souq.account.orders') }}</h1>

    @if ($orders->isEmpty())
        <div class="card text-center text-sm text-stone-500">{{ __('souq.account.no_orders') }}</div>
    @else
        <div class="overflow-x-auto rounded-2xl bg-white shadow-sm ring-1 ring-stone-200/70">
            <table class="min-w-full divide-y divide-stone-100 text-sm">
                <thead class="bg-stone-50 text-xs text-stone-500">
                    <tr>
                        <th class="px-4 py-2.5 text-start font-medium">{{ __('souq.account.order_number') }}</th>
                        <th class="px-4 py-2.5 text-start font-medium">{{ __('souq.account.placed_at') }}</th>
                        <th class="px-4 py-2.5 text-start font-medium">{{ __('souq.cart.items', ['count' => '']) }}</th>
                        <th class="px-4 py-2.5 text-start font-medium">{{ __('souq.cart.total') }}</th>
                        <th class="px-4 py-2.5 text-start font-medium">{{ __('souq.admin.change_status') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach ($orders as $order)
                        <tr class="hover:bg-stone-50/70">
                            <td class="px-4 py-2.5"><a href="{{ route('account.order', $order) }}" class="font-semibold text-brand-700 hover:underline">{{ $order->number }}</a></td>
                            <td class="px-4 py-2.5 text-stone-600">{{ optional($order->placed_at)->translatedFormat('j M Y') }}</td>
                            <td class="px-4 py-2.5 text-stone-600">{{ $order->items_count }}</td>
                            <td class="px-4 py-2.5"><x-money :amount="$order->total" :currency="$order->currency" class="font-semibold" /></td>
                            <td class="px-4 py-2.5"><x-status-badge :status="$order->status" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $orders->links() }}</div>
    @endif
@endsection
