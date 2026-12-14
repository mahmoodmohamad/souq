@extends('layouts.admin')

@section('title', __('souq.admin.shipping'))

@section('content')
    <div class="mb-4 flex justify-end">
        <a href="{{ route('admin.shipping.create') }}" class="btn-primary py-2 text-xs">{{ __('souq.admin.new_zone') }}</a>
    </div>

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($zones as $zone)
            <div class="card">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-semibold">{{ $zone->label() }}</p>
                    <a href="{{ route('admin.shipping.edit', $zone) }}" class="text-xs font-semibold text-brand-700 hover:underline">{{ __('souq.actions.edit') }}</a>
                </div>
                <p class="mt-1 text-xs text-stone-500">{{ $zone->city ?: 'كل المدن' }} · {{ $zone->min_days }}–{{ $zone->max_days }} أيام</p>
                <p class="mt-2 text-sm"><x-money :amount="$zone->cost" /> @if ($zone->free_over) <span class="text-xs text-stone-500">· مجاني فوق <x-money :amount="$zone->free_over" /></span> @endif</p>
            </div>
        @endforeach
    </div>
@endsection
