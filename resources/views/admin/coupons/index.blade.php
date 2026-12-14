@extends('layouts.admin')

@section('title', __('souq.admin.coupons'))

@section('content')
    <div class="mb-4 flex justify-end">
        <a href="{{ route('admin.coupons.create') }}" class="btn-primary py-2 text-xs">{{ __('souq.admin.new_coupon') }}</a>
    </div>

    <div class="overflow-x-auto rounded-2xl bg-white shadow-sm ring-1 ring-stone-200/70">
        <table class="min-w-full divide-y divide-stone-100 text-sm">
            <thead class="bg-stone-50 text-xs text-stone-500">
                <tr>
                    <th class="px-4 py-2.5 text-start font-medium">الكود</th>
                    <th class="px-4 py-2.5 text-start font-medium">النوع</th>
                    <th class="px-4 py-2.5 text-start font-medium">القيمة</th>
                    <th class="px-4 py-2.5 text-start font-medium">استخدام</th>
                    <th class="px-4 py-2.5 text-start font-medium">الحالة</th>
                    <th class="px-4 py-2.5"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @foreach ($coupons as $coupon)
                    <tr>
                        <td class="px-4 py-2.5 font-semibold">{{ $coupon->code }}</td>
                        <td class="px-4 py-2.5 text-stone-600">{{ $coupon->type === 'percent' ? '%' : 'ثابت' }}</td>
                        <td class="px-4 py-2.5">{{ $coupon->value }}</td>
                        <td class="px-4 py-2.5 text-stone-600">{{ $coupon->used_count }} / {{ $coupon->usage_limit ?? '∞' }}</td>
                        <td class="px-4 py-2.5">
                            <span class="chip {{ $coupon->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-stone-100 text-stone-500' }}">{{ $coupon->is_active ? 'شغال' : 'موقوف' }}</span>
                        </td>
                        <td class="px-4 py-2.5 text-end">
                            <a href="{{ route('admin.coupons.edit', $coupon) }}" class="text-xs font-semibold text-brand-700 hover:underline">{{ __('souq.actions.edit') }}</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $coupons->links() }}</div>
@endsection
