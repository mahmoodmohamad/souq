@extends('layouts.admin')

@section('title', __('souq.admin.new_coupon'))

@section('content')
    <form method="POST" action="{{ $coupon->exists ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}" class="card max-w-2xl space-y-3">
        @csrf
        @if ($coupon->exists) @method('PUT') @endif

        <x-field name="code" label="الكود"><x-input name="code" :value="$coupon->code" required /></x-field>
        <div class="grid gap-3 sm:grid-cols-2">
            <x-field name="type" label="النوع">
                <x-select name="type" :options="['percent' => 'نسبة %', 'fixed' => 'مبلغ ثابت']" :selected="$coupon->type" />
            </x-field>
            <x-field name="value" label="القيمة"><x-input name="value" type="number" step="0.01" :value="$coupon->value" required /></x-field>
            <x-field name="min_subtotal" label="أقل مبلغ للطلب"><x-input name="min_subtotal" type="number" step="0.01" :value="$coupon->min_subtotal" /></x-field>
            <x-field name="max_discount" label="أقصى خصم"><x-input name="max_discount" type="number" step="0.01" :value="$coupon->max_discount" /></x-field>
            <x-field name="usage_limit" label="عدد الاستخدامات"><x-input name="usage_limit" type="number" :value="$coupon->usage_limit" /></x-field>
            <x-field name="ends_at" label="ينتهي في"><x-input name="ends_at" type="date" :value="optional($coupon->ends_at)->toDateString()" /></x-field>
        </div>
        <label class="flex items-center gap-2 text-sm text-stone-600">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $coupon->is_active)) class="h-4 w-4 rounded border-stone-300 text-brand-700"> شغال
        </label>
        <div class="flex gap-2">
            <button class="btn-primary">{{ __('souq.actions.save') }}</button>
            <a href="{{ route('admin.coupons.index') }}" class="btn-ghost">{{ __('souq.actions.back') }}</a>
        </div>
    </form>
@endsection
