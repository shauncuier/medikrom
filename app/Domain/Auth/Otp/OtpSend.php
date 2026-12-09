<?php

namespace App\Domain\Auth\Otp;

/**
 * Outcome of asking for a code: sent, or refused with the seconds until another may be asked for.
 */
final readonly class OtpSend
{
    private function __construct(
        public bool $refused,
        public int $retryAfter,
        public bool $tooSoon,
    ) {}

    public static function accepted(int $retryAfter): self
    {
        return new self(false, $retryAfter, false);
    }

    public static function wait(int $retryAfter): self
    {
        return new self(true, $retryAfter, true);
    }

    public static function limited(int $retryAfter): self
    {
        return new self(true, $retryAfter, false);
    }

    public function sent(): bool
    {
        return ! $this->refused;
    }

    /** Translation key for a refused send. */
    public function errorKey(): string
    {
        return $this->tooSoon ? 'auth.otp.resend_wait' : 'auth.otp.too_many_sends';
    }
}
