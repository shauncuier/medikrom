<?php

namespace App\Support;

final class BanglaDigits
{
    private const LATIN = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

    private const BANGLA = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];

    public static function toBangla(string $text): string
    {
        return strtr($text, array_combine(self::LATIN, self::BANGLA));
    }

    public static function toLatin(string $text): string
    {
        return strtr($text, array_combine(self::BANGLA, self::LATIN));
    }
}
