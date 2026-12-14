@extends('layouts.storefront')

@section('title', __('souq.nav.register'))

@section('content')
    <div class="mx-auto max-w-sm">
        <div class="card space-y-4">
            <h1 class="text-lg font-bold text-stone-900">{{ __('souq.nav.register') }}</h1>
            <form method="POST" action="{{ route('register.store') }}" class="space-y-3">
                @csrf
                <x-field name="name" :label="__('souq.checkout.name')"><x-input name="name" :value="old('name')" required autofocus /></x-field>
                <x-field name="email" :label="__('souq.checkout.email')"><x-input name="email" type="email" :value="old('email')" required /></x-field>
                <x-field name="phone" :label="__('souq.checkout.phone')"><x-input name="phone" :value="old('phone')" /></x-field>
                <x-field name="password" label="كلمة المرور"><x-input name="password" type="password" required /></x-field>
                <x-field name="password_confirmation" label="تأكيد كلمة المرور"><x-input name="password_confirmation" type="password" required /></x-field>
                <button class="btn-primary w-full">{{ __('souq.actions.register') }}</button>
            </form>
            <p class="text-center text-xs text-stone-500">
                <a href="{{ route('login') }}" class="font-semibold text-brand-700 hover:underline">{{ __('souq.nav.login') }}</a>
            </p>
        </div>
    </div>
@endsection
