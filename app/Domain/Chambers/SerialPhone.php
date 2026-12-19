<?php

namespace App\Domain\Chambers;

use App\Support\BanglaDigits;
use App\Support\Phone;

/**
 * The number patients call to book a serial: a Bangladeshi mobile (stored as +8801XXXXXXXXX)
 * or a landline (stored in national form, 0 followed by 7 to 10 digits, e.g. 029123456).
 */
final class SerialPhone
{
    public static function normalize(string $input): ?string
    {
        $mobile = Phone::normalize($input);

        if ($mobile !== null) {
            return $mobile;
        }

        $digits = preg_replace('/[\s\-().]/u', '', BanglaDigits::toLatin(trim($input))) ?? '';

        $national = match (true) {
            str_starts_with($digits, '+880') => '0'.substr($digits, 4),
            str_starts_with($digits, '880') => '0'.substr($digits, 3),
            default => $digits,
        };

        // Landlines start 02–09; 01 is mobile, which Phone already accepted or refused.
        return preg_match('/^0[2-9]\d{6,9}$/D', $national) === 1 ? $national : null;
    }

    /** How the number is shown: mobiles in their familiar 01XXXXXXXXX form. */
    public static function display(string $stored): string
    {
        return str_starts_with($stored, '+88') ? substr($stored, 3) : $stored;
    }
}
