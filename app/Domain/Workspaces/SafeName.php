<?php

namespace App\Domain\Workspaces;

use Closure;

/**
 * Names that end up in invitation SMS (practice name, and the doctor names it is built from) must
 * not carry a link, a phone number or hidden characters: otherwise an invitation becomes a way to
 * text anyone a phishing link or a call-back number under Medikrom's name.
 */
final class SafeName
{
    /** Common and abused top-level domains; "Dr.Karim" (no TLD) stays allowed. */
    private const TLDS = 'com|net|org|info|biz|bd|io|co|me|app|ly|link|site|online|top|xyz|club|shop|live|in|us|uk|ru|cn|tk|ml|ga|cf|gq|gl|to|cc|ws|tv|page|dev|bit';

    public static function isSafe(string $name): bool
    {
        $patterns = [
            '~[a-z][a-z0-9+.\-]*://~i',
            '~\bwww\.~i',
            '~[\p{L}\p{N}\-]\.(?:'.self::TLDS.')(?![\p{L}\p{N}])~iu',
            '~[0-9০-৯]{5,}~u',
            '~\p{Cc}~u',
            // Bidirectional overrides and isolates can make text read differently from what is stored.
            '~[\x{202A}-\x{202E}\x{2066}-\x{2069}]~u',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $name) === 1) {
                return false;
            }
        }

        return preg_match('//u', $name) === 1;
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
