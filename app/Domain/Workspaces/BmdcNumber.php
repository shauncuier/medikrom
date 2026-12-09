<?php

namespace App\Domain\Workspaces;

use App\Support\BanglaDigits;

/**
 * BMDC registration numbers: Latin letters and digits, optionally split by spaces, hyphens or
 * slashes. Stored as entered (trimmed, upper-cased, Latin digits); uniqueness is checked on the
 * key, which keeps only letters and digits and drops leading zeros, so "A-12345", "a 12345" and
 * "A-012345" are the same doctor.
 */
final class BmdcNumber
{
    public const MAX_LENGTH = 20;

    private const FORMAT = '/^[A-Z0-9](?:[A-Z0-9 \/-]*[A-Z0-9])?$/D';

    public static function normalize(string $input): string
    {
        $value = mb_strtoupper(BanglaDigits::toLatin(trim($input)));

        return preg_replace('/\s+/u', ' ', $value) ?? $value;
    }

    public static function isValid(string $normalized): bool
    {
        return strlen($normalized) <= self::MAX_LENGTH
            && preg_match(self::FORMAT, $normalized) === 1
            && preg_match('/\d/', $normalized) === 1;
    }

    /** Letters and digits only, with leading zeros dropped from each run of digits: A-012345 → A12345. */
    public static function key(string $normalized): string
    {
        $key = preg_replace('/[^A-Z0-9]/', '', $normalized) ?? '';

        return preg_replace_callback('/\d+/', fn (array $digits) => ltrim($digits[0], '0') === '' ? '0' : ltrim($digits[0], '0'), $key) ?? $key;
    }
}
