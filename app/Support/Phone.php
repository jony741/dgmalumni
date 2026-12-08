<?php

namespace App\Support;

class Phone
{
    /**
     * Convert Bangla digits (০-৯) to ASCII digits.
     */
    public static function asciiDigits(string $value): string
    {
        return strtr($value, array_flip(['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯']));
    }

    /**
     * Normalise a Bangladeshi mobile number to 01XXXXXXXXX where possible.
     * Values that cannot be normalised are returned cleaned so validation can reject them.
     */
    public static function normalise(mixed $value): ?string
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        $phone = preg_replace('/[\s\-()]/', '', self::asciiDigits((string) $value));
        $phone = preg_replace('/^\+?88(?=0?1[3-9]\d{8}$)/', '', $phone);

        return preg_match('/^1[3-9]\d{8}$/', $phone) ? '0'.$phone : $phone;
    }

    /**
     * 01812345678 → 018******78
     */
    public static function mask(?string $phone): string
    {
        if ($phone === null || strlen($phone) < 6) {
            return '';
        }

        return substr($phone, 0, 3).str_repeat('*', strlen($phone) - 5).substr($phone, -2);
    }
}
