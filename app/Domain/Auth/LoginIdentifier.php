<?php

namespace App\Domain\Auth;

use App\Support\Phone;
use Illuminate\Support\Str;

/**
 * The single "Mobile number or email" field: anything with an @ is an email (lowercased),
 * anything else must be a Bangladeshi mobile number (normalised to +8801…, Bangla digits allowed).
 */
final readonly class LoginIdentifier
{
    private function __construct(
        public string $column,
        public string $value,
    ) {}

    public static function parse(mixed $input): ?self
    {
        if (! is_string($input) || trim($input) === '') {
            return null;
        }

        $input = trim($input);

        if (str_contains($input, '@')) {
            return new self('email', Str::lower($input));
        }

        $phone = Phone::normalize($input);

        return $phone === null ? null : new self('phone', $phone);
    }

    public function isPhone(): bool
    {
        return $this->column === 'phone';
    }
}
