<?php

namespace App\Support;

class Money
{
    public static function format(string|int|float|null $amount, int $decimals = 0): string
    {
        return 'TZS '.number_format((float) $amount, $decimals);
    }

    public static function formatShort(string|int|float|null $amount): string
    {
        $value = (float) $amount;

        return match (true) {
            $value >= 1_000_000 => 'TZS '.number_format($value / 1_000_000, 1).'M',
            $value >= 1_000 => 'TZS '.number_format($value / 1_000, 0).'K',
            default => 'TZS '.number_format($value, 0),
        };
    }
}
