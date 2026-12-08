<?php

namespace App\Support;

class Bangla
{
    /**
     * Render a number with Bangla digits: 500 → ৫০০, 1500.5 → ১,৫০০.৫০
     */
    public static function number(float|int|string $value): string
    {
        $value = (float) $value;
        $formatted = number_format($value, floor($value) == $value ? 0 : 2);

        return strtr($formatted, ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯']);
    }

    public static function taka(float|int|string $value): string
    {
        return '৳'.self::number($value);
    }
}
