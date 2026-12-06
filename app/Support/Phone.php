<?php

namespace App\Support;

/**
 * Bangladeshi mobile numbers, normalised to E.164 (+8801[3-9]XXXXXXXX).
 */
final class Phone
{
    private const MOBILE = '/^\+8801[3-9]\d{8}$/D';

    public static function normalize(string $input): ?string
    {
        $digits = BanglaDigits::toLatin(trim($input));
        $digits = preg_replace('/[\s\-().]/u', '', $digits) ?? '';

        if (preg_match('/^\+?\d+$/D', $digits) !== 1) {
            return null;
        }

        $national = match (true) {
            str_starts_with($digits, '+880') => '0'.substr($digits, 4),
            str_starts_with($digits, '00880') => '0'.substr($digits, 5),
            str_starts_with($digits, '880') => '0'.substr($digits, 3),
            default => $digits,
        };

        if (preg_match('/^01\d{9}$/D', $national) !== 1) {
            return null;
        }

        $phone = '+88'.$national;

        return preg_match(self::MOBILE, $phone) === 1 ? $phone : null;
    }

    public static function isValid(string $input): bool
    {
        return self::normalize($input) !== null;
    }

    public static function lastFour(string $phone): string
    {
        return substr($phone, -4);
    }

    /** For log lines: country code and the last four digits only. */
    public static function mask(string $phone): string
    {
        return '+880'.str_repeat('*', 7).self::lastFour($phone);
    }
}
