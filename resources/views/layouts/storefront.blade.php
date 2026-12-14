<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#c2410c">
    <title>@yield('title', __('souq.store')) — {{ __('souq.store') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-stone-50 text-stone-800 antialiased">
    <header class="sticky top-0 z-30 border-b border-stone-200 bg-white/95 backdrop-blur">
        <div class="mx-auto flex max-w-7xl items-center gap-4 px-4 py-3">
            <a href="{{ route('home') }}" class="flex items-center gap-2">
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-brand-700 text-base font-black text-white">س</span>
                <span class="text-lg font-bold text-stone-900">{{ __('souq.store') }}</span>
            </a>

            <nav class="hidden items-center gap-5 md:flex">
                <a href="{{ route('home') }}" class="nav-link">{{ __('souq.nav.home') }}</a>
                <a href="{{ route('shop') }}" class="nav-link">{{ __('souq.nav.shop') }}</a>
                @auth
                    <a href="{{ route('account.orders') }}" class="nav-link">{{ __('souq.nav.orders') }}</a>
                @endauth
                @if (auth()->user()?->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="nav-link">{{ __('souq.nav.admin') }}</a>
                @endif
            </nav>

            <form method="GET" action="{{ route('shop') }}" class="ms-auto hidden max-w-xs flex-1 md:block">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('souq.shop.search_placeholder') }}" class="field-input py-2">
            </form>

            <div class="ms-auto flex items-center gap-2 md:ms-0">
                <a href="{{ route('cart.index') }}" class="relative rounded-xl bg-stone-100 px-3 py-2 text-sm font-semibold text-stone-700 hover:bg-stone-200">
                    {{ __('souq.nav.cart') }}
                    @php($count = app(\App\Services\CartService::class)->current(request(), create: false)?->itemCount() ?? 0)
                    @if ($count)
                        <span class="ms-1 rounded-full bg-brand-700 px-1.5 py-0.5 text-[10px] text-white">{{ $count }}</span>
                    @endif
                </a>

                @auth
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn-ghost py-2 text-xs">{{ __('souq.nav.logout') }}</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn-ghost py-2 text-xs">{{ __('souq.nav.login') }}</a>
                @endauth

                <a href="{{ request()->fullUrlWithQuery(['lang' => app()->getLocale() === 'ar' ? 'en' : 'ar']) }}"
                   class="rounded-lg px-2 py-1 text-xs font-bold text-stone-500 ring-1 ring-stone-200">
                    {{ app()->getLocale() === 'ar' ? 'EN' : 'ع' }}
                </a>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-6">
        @if (session('status'))
            <div class="mb-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 ring-1 ring-emerald-200">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm font-medium text-red-700 ring-1 ring-red-200">
                {{ $errors->first() }}
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="mt-12 border-t border-stone-200 bg-white">
        <div class="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-6 text-xs text-stone-500 sm:flex-row sm:items-center sm:justify-between">
            <p>{{ __('souq.store') }} — {{ __('souq.tagline') }}</p>
            <p>demo@souq.test · {{ config('souq.store.support_email') }}</p>
        </div>
    </footer>
</body>
</html>
