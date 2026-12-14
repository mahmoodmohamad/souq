@extends('layouts.storefront')

@section('title', 'الدفع (تجريبي)')

@section('content')
    <div class="mx-auto max-w-lg">
        <div class="card space-y-4 text-center">
            <span class="chip mx-auto bg-amber-50 text-amber-700">بوابة دفع تجريبية — بدون أي مبلغ حقيقي</span>
            <h1 class="text-xl font-bold text-stone-900">{{ __('souq.checkout.payment') }}</h1>
            <p class="text-sm text-stone-500">
                {{ __('souq.account.order_number') }}: <b>{{ $order->number }}</b><br>
                {{ __('souq.cart.total') }}: <x-money :amount="$order->total" :currency="$order->currency" class="font-bold text-stone-900" />
            </p>

            <form method="POST" action="{{ route('checkout.fake.complete', $order->number) }}" class="space-y-2">
                @csrf
                <input type="hidden" name="reference" value="{{ $reference }}">
                <button name="outcome" value="paid" class="btn-primary w-full">{{ __('souq.actions.pay_now') }}</button>
                <button name="outcome" value="failed" class="btn-ghost w-full text-red-600">محاكاة فشل الدفع</button>
            </form>
        </div>
    </div>
@endsection
