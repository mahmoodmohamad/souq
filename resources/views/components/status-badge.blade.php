@props(['status'])
@php
    $tones = [
        'pending' => 'bg-amber-50 text-amber-700',
        'paid' => 'bg-emerald-50 text-emerald-700',
        'shipped' => 'bg-sky-50 text-sky-700',
        'delivered' => 'bg-brand-50 text-brand-700',
        'cancelled' => 'bg-stone-100 text-stone-500',
        'unpaid' => 'bg-stone-100 text-stone-600',
        'failed' => 'bg-red-50 text-red-700',
        'refunded' => 'bg-stone-100 text-stone-600',
    ];
@endphp
<span class="chip {{ $tones[$status] ?? 'bg-stone-100 text-stone-600' }}">{{ __('souq.statuses.'.$status) === 'souq.statuses.'.$status ? __('souq.payment_statuses.'.$status) : __('souq.statuses.'.$status) }}</span>
