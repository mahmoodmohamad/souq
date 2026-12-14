@extends('layouts.admin')

@section('title', $order->number)

@section('content')
    <div class="grid gap-4 lg:grid-cols-[1fr_340px]">
        <div class="space-y-4">
            <div class="card">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-sm font-bold">{{ __('souq.account.order_details') }}</h2>
                    <x-status-badge :status="$order->status" />
                </div>
                <ul class="divide-y divide-stone-100 text-sm">
                    @foreach ($order->items as $item)
                        <li class="flex items-center justify-between gap-2 py-2">
                            <span class="min-w-0">
                                <span class="block truncate">{{ $item->name }}</span>
                                <span class="block text-xs text-stone-500">{{ $item->sku }} × {{ $item->quantity }}</span>
                            </span>
                            <x-money :amount="$item->line_total" class="font-semibold" />
                        </li>
                    @endforeach
                </ul>
                <dl class="mt-3 space-y-1 border-t border-stone-100 pt-3 text-sm">
                    <div class="flex justify-between"><dt class="text-stone-500">{{ __('souq.cart.subtotal') }}</dt><dd><x-money :amount="$order->subtotal" /></dd></div>
                    <div class="flex justify-between"><dt class="text-stone-500">{{ __('souq.cart.discount') }}</dt><dd>-<x-money :amount="$order->discount" /></dd></div>
                    <div class="flex justify-between"><dt class="text-stone-500">{{ __('souq.cart.shipping') }}</dt><dd><x-money :amount="$order->shipping" /></dd></div>
                    <div class="flex justify-between text-base"><dt class="font-semibold">{{ __('souq.cart.total') }}</dt><dd><x-money :amount="$order->total" :currency="$order->currency" class="font-black text-brand-800" /></dd></div>
                </dl>
            </div>

            <div class="card text-sm">
                <h2 class="mb-2 text-sm font-bold">{{ __('souq.account.history') }}</h2>
                <ol class="space-y-2">
                    @foreach ($order->history as $entry)
                        <li class="border-s-2 border-brand-200 ps-3">
                            <p class="text-xs font-semibold">{{ __('souq.statuses.'.$entry->to_status) }}</p>
                            <p class="text-xs text-stone-500">{{ $entry->created_at->translatedFormat('j M Y — g:i A') }} @if ($entry->note) · {{ $entry->note }} @endif</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>

        <aside class="space-y-4">
            <div class="card">
                <h2 class="mb-2 text-sm font-bold">{{ __('souq.admin.change_status') }}</h2>
                <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="space-y-2">
                    @csrf @method('PATCH')
                    <x-select name="status" :options="collect(\App\Models\Order::TRANSITIONS[$order->status] ?? [])->mapWithKeys(fn ($s) => [$s => __('souq.statuses.'.$s)])->all()" placeholder="—" />
                    <x-input name="note" placeholder="{{ __('souq.checkout.notes') }}" />
                    <button class="btn-primary w-full py-2 text-xs" @disabled(empty(\App\Models\Order::TRANSITIONS[$order->status]))>{{ __('souq.actions.save') }}</button>
                </form>
            </div>

            <div class="card text-sm">
                <h2 class="mb-2 text-sm font-bold">{{ __('souq.checkout.contact') }}</h2>
                <p class="text-stone-600">{{ $order->customer_name }}<br>{{ $order->email }}<br>{{ $order->phone }}</p>
                <p class="mt-2 text-stone-600">{{ $order->address }}<br>{{ $order->city }}</p>
                @if ($order->shippingZone)
                    <p class="mt-2 text-xs text-stone-500">{{ $order->shippingZone->label() }}</p>
                @endif
            </div>

            <div class="card text-sm">
                <h2 class="mb-2 text-sm font-bold">{{ __('souq.checkout.payment') }}</h2>
                <p class="text-stone-600">{{ $order->payment_gateway }} · {{ __('souq.payment_statuses.'.$order->payment_status) }}</p>
                @foreach ($order->payments as $payment)
                    <p class="mt-1 text-xs text-stone-500">{{ $payment->reference }} · {{ $payment->status }}</p>
                @endforeach
            </div>
        </aside>
    </div>
@endsection
