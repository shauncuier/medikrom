<?php

namespace App\Domain\Auth\Otp;

enum OtpCheck
{
    case Passed;
    case Invalid;
    case Expired;
    case TooManyAttempts;
    case Throttled;

    public function passed(): bool
    {
        return $this === self::Passed;
    }

    /** Translation key shown under the code field. */
    public function errorKey(): string
    {
        return match ($this) {
            self::Passed, self::Invalid => 'auth.otp.invalid',
            self::Expired => 'auth.otp.expired',
            self::TooManyAttempts => 'auth.otp.too_many_attempts',
            self::Throttled => 'auth.otp.throttled',
        };
    }
}
