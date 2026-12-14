@extends('layouts.admin')

@section('title', __('souq.admin.orders'))

@section('content')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap gap-1">
            <a href="{{ route('admin.orders.index') }}" @class(['chip', 'bg-brand-700 text-white' => ! request('status'), 'bg-white text-stone-600 ring-1 ring-stone-200' => (bool) request('status')])>{{ __('souq.shop.all') }}</a>
            @foreach (\App\Models\Order::TRANSITIONS as $status => $next)
                <a href="{{ route('admin.orders.index', ['status' => $status]) }}"
                   @class(['chip', 'bg-brand-700 text-white' => request('status') === $status, 'bg-white text-stone-600 ring-1 ring-stone-200' => request('status') !== $status])>
                    {{ __('souq.statuses.'.$status) }} ({{ $statusCounts[$status] ?? 0 }})
                </a>
            @endforeach
        </div>
        <form method="GET" class="flex gap-2">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('souq.account.order_number') }}" class="field-input py-2 text-sm">
            <button class="btn-ghost py-2 text-xs">{{ __('souq.actions.search') }}</button>
        </form>
    </div>

    <div class="overflow-x-auto rounded-2xl bg-white shadow-sm ring-1 ring-stone-200/70">
        <table class="min-w-full divide-y divide-stone-100 text-sm">
            <thead class="bg-stone-50 text-xs text-stone-500">
                <tr>
                    <th class="px-4 py-2.5 text-start font-medium">{{ __('souq.account.order_number') }}</th>
                    <th class="px-4 py-2.5 text-start font-medium">{{ __('souq.checkout.name') }}</th>
                    <th class="px-4 py-2.5 text-start font-medium">{{ __('souq.account.placed_at') }}</th>
                    <th class="px-4 py-2.5 text-start font-medium">{{ __('souq.cart.total') }}</th>
                    <th class="px-4 py-2.5 text-start font-medium">{{ __('souq.admin.change_status') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @foreach ($orders as $order)
                    <tr class="hover:bg-stone-50/70">
                        <td class="px-4 py-2.5"><a href="{{ route('admin.orders.show', $order) }}" class="font-semibold text-brand-700 hover:underline">{{ $order->number }}</a></td>
                        <td class="px-4 py-2.5 text-stone-600">{{ $order->customer_name }}<span class="block text-xs text-stone-400">{{ $order->email }}</span></td>
                        <td class="px-4 py-2.5 text-stone-600">{{ optional($order->placed_at)->translatedFormat('j M Y') }}</td>
                        <td class="px-4 py-2.5"><x-money :amount="$order->total" :currency="$order->currency" class="font-semibold" /></td>
                        <td class="px-4 py-2.5"><x-status-badge :status="$order->status" /></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $orders->links() }}</div>
@endsection
