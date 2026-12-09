<?php

namespace App\Support;

/** Money helpers. All arithmetic is done in integer cents to avoid float drift. */
class Money
{
    public static function cents($value): int
    {
        return (int) round(((float) $value) * 100);
    }

    public static function dec(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $cents = abs($cents);
        return $sign . intdiv($cents, 100) . '.' . str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function fmt($value): string
    {
        return number_format((float) $value, 2);
    }
}
