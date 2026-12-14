<?php

namespace App\Support;

class Money
{
    public static function format(float|string|null $amount, ?string $currency = null): string
    {
        $currency = $currency ?: config('souq.currency', 'EGP');
        $symbol = $currency === 'EGP' ? 'ج.م' : $currency;

        return number_format((float) $amount, 2).' '.$symbol;
    }

    public static function round(float|int|string $amount): float
    {
        return round((float) $amount, 2);
    }
}
