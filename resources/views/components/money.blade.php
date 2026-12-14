@props(['amount', 'currency' => null])
<span {{ $attributes->merge(['class' => 'tabular-nums']) }}>{{ \App\Support\Money::format($amount, $currency) }}</span>
