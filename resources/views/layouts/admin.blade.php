@php
    $links = [
        ['route' => 'admin.dashboard', 'label' => __('souq.admin.dashboard')],
        ['route' => 'admin.products.index', 'label' => __('souq.admin.products')],
        ['route' => 'admin.categories.index', 'label' => __('souq.admin.categories')],
        ['route' => 'admin.orders.index', 'label' => __('souq.admin.orders')],
        ['route' => 'admin.coupons.index', 'label' => __('souq.admin.coupons')],
        ['route' => 'admin.shipping.index', 'label' => __('souq.admin.shipping')],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('souq.admin.dashboard')) — {{ __('souq.store') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-stone-100 text-stone-800 antialiased">
<div class="mx-auto flex min-h-screen max-w-[1500px]">
    <aside class="sticky top-0 hidden h-screen w-60 shrink-0 flex-col border-e border-stone-200 bg-white px-3 py-5 lg:flex">
        <a href="{{ route('admin.dashboard') }}" class="mb-5 flex items-center gap-2 px-2">
            <span class="grid h-9 w-9 place-items-center rounded-xl bg-stone-900 text-sm font-black text-white">س</span>
            <span class="text-sm font-bold text-stone-900">{{ __('souq.store') }} · {{ __('souq.nav.admin') }}</span>
        </a>
        <nav class="flex-1 space-y-1">
            @foreach ($links as $link)
                <a href="{{ route($link['route']) }}"
                   @class(['flex items-center rounded-xl px-3 py-2 text-sm font-medium transition', 'bg-brand-50 text-brand-800' => request()->routeIs($link['route']) || request()->routeIs(str_replace('.index', '.*', $link['route'])), 'text-stone-600 hover:bg-stone-100' => ! (request()->routeIs($link['route']) || request()->routeIs(str_replace('.index', '.*', $link['route'])))])>
                    {{ $link['label'] }}
                </a>
            @endforeach
        </nav>
        <a href="{{ route('home') }}" class="mt-3 rounded-xl px-3 py-2 text-xs font-semibold text-stone-500 hover:bg-stone-100">← {{ __('souq.nav.home') }}</a>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="flex items-center gap-3 border-b border-stone-200 bg-white px-4 py-3">
            <h1 class="text-sm font-semibold text-stone-700">@yield('title', __('souq.admin.dashboard'))</h1>
            <div class="ms-auto flex items-center gap-3 text-xs text-stone-500">
                <span>{{ auth()->user()->name }}</span>
                <a href="{{ request()->fullUrlWithQuery(['lang' => app()->getLocale() === 'ar' ? 'en' : 'ar']) }}" class="rounded-lg px-2 py-1 font-bold ring-1 ring-stone-200">
                    {{ app()->getLocale() === 'ar' ? 'EN' : 'ع' }}
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="font-semibold text-stone-600 hover:text-brand-700">{{ __('souq.nav.logout') }}</button>
                </form>
            </div>
        </header>

        <main class="flex-1 px-4 py-5">
            @if (session('status'))
                <div class="mb-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 ring-1 ring-emerald-200">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700 ring-1 ring-red-200">{{ $errors->first() }}</div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
