<?php

namespace App\Domain\Workspaces;

use Closure;
use Normalizer;

/**
 * Names that end up in invitation SMS and email (practice name, the doctor names it is built
 * from, the inviter's account name) must not carry a link, a phone number or hidden characters:
 * otherwise an invitation becomes a way to text anyone a phishing link or a call-back number
 * under Medikrom's name. Checked after NFKC normalisation, so fullwidth letters and dots count.
 */
final class SafeName
{
    /** Zero-width non-joiner and joiner shape Bangla conjuncts; every other format character is refused. */
    private const ALLOWED_FORMAT = ["\u{200C}", "\u{200D}"];

    public static function isSafe(string $name): bool
    {
        if (preg_match('//u', $name) !== 1) {
            return false;
        }

        $normalized = Normalizer::normalize($name, Normalizer::FORM_KC);

        if (! is_string($normalized)) {
            return false;
        }

        // Ideographic and other dot look-alikes that NFKC keeps.
        $normalized = str_replace(["\u{3002}", "\u{FF61}", "\u{2024}", "\u{FE52}"], '.', $normalized);

        $formatCharacters = preg_replace('/[^\p{Cf}]/u', '', $normalized) ?? '';
        if (str_replace(self::ALLOWED_FORMAT, '', $formatCharacters) !== '') {
            return false;
        }

        $patterns = [
            '~\p{Cc}~u',
            '~[a-z][a-z0-9+.\-]*://~iu',
            '~\bwww\.~iu',
            // Any "<letters/digits>.<2+ letters>" with no space after the dot: evil.click, Dr.Me.
            '~[\p{L}\p{N}][\x{200C}\x{200D}]*\.[\x{200C}\x{200D}]*\p{L}{2,}~u',
            '~[0-9০-৯]{5,}~u',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $normalized) === 1) {
                return false;
            }
        }

        // Phone numbers split by spaces, dashes, dots, brackets, slashes or plus signs.
        return ! self::hasLongNumber($normalized);
    }

    /** Seven or more digits (Latin or Bangla) in one run broken only by separators. */
    private static function hasLongNumber(string $name): bool
    {
        preg_match_all('~[0-9০-৯](?:[\s\-.()/+]*[0-9০-৯])*~u', $name, $runs);

        foreach ($runs[0] as $run) {
            if (preg_match_all('~[0-9০-৯]~u', $run) >= 7) {
                return true;
            }
        }

        return false;
    }

    /** A validation rule closure with the EN/BN message. */
    public static function rule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (is_string($value) && ! self::isSafe($value)) {
                $fail('app.practice.unsafe_name')->translate();
            }
        };
    }
}
