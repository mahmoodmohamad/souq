@extends('layouts.admin')

@section('title', __('souq.admin.new_zone'))

@section('content')
    <form method="POST" action="{{ $zone->exists ? route('admin.shipping.update', $zone) : route('admin.shipping.store') }}" class="card max-w-2xl space-y-3">
        @csrf
        @if ($zone->exists) @method('PUT') @endif

        <x-field name="name" label="الاسم"><x-input name="name" :value="$zone->name" required /></x-field>
        <x-field name="name_en" label="Name (EN)"><x-input name="name_en" :value="$zone->name_en" /></x-field>
        <x-field name="city" label="المدينة" hint="اتركه فاضي لو المنطقة لأي مدينة"><x-input name="city" :value="$zone->city" /></x-field>
        <div class="grid gap-3 sm:grid-cols-2">
            <x-field name="cost" label="تكلفة الشحن"><x-input name="cost" type="number" step="0.01" :value="$zone->cost" required /></x-field>
            <x-field name="free_over" label="مجاني فوق"><x-input name="free_over" type="number" step="0.01" :value="$zone->free_over" /></x-field>
            <x-field name="min_days" label="أقل أيام"><x-input name="min_days" type="number" :value="$zone->min_days" /></x-field>
            <x-field name="max_days" label="أقصى أيام"><x-input name="max_days" type="number" :value="$zone->max_days" /></x-field>
        </div>
        <label class="flex items-center gap-2 text-sm text-stone-600">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $zone->is_active)) class="h-4 w-4 rounded border-stone-300 text-brand-700"> شغالة
        </label>
        <div class="flex gap-2">
            <button class="btn-primary">{{ __('souq.actions.save') }}</button>
            <a href="{{ route('admin.shipping.index') }}" class="btn-ghost">{{ __('souq.actions.back') }}</a>
        </div>
    </form>
@endsection
