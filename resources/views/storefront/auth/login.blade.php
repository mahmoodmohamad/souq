@extends('layouts.storefront')

@section('title', __('souq.nav.login'))

@section('content')
    <div class="mx-auto max-w-sm">
        <div class="card space-y-4">
            <h1 class="text-lg font-bold text-stone-900">{{ __('souq.nav.login') }}</h1>
            <form method="POST" action="{{ route('login.store') }}" class="space-y-3">
                @csrf
                <x-field name="email" :label="__('souq.checkout.email')">
                    <x-input name="email" type="email" :value="old('email')" required autofocus />
                </x-field>
                <x-field name="password" label="كلمة المرور">
                    <x-input name="password" type="password" required />
                </x-field>
                <button class="btn-primary w-full">{{ __('souq.actions.login') }}</button>
            </form>
            <p class="text-center text-xs text-stone-500">
                <a href="{{ route('register') }}" class="font-semibold text-brand-700 hover:underline">{{ __('souq.nav.register') }}</a>
            </p>
        </div>
    </div>
@endsection
