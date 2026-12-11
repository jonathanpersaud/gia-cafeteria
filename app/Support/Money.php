<?php

namespace App\Support;

final class Money
{
    /** 1500 → "G$1,500", -2000 → "−G$2,000" (Unicode minus, as in the prototype). Amounts are whole Guyana dollars. */
    public static function format(int $amount): string
    {
        $sign = $amount < 0 ? '−' : '';

        return $sign.config('cafeteria.currency').number_format(abs($amount));
    }
}
