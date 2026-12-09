<?php

namespace App\Domain\Auth\Otp;

use App\Domain\Notifications\Logs\SmsLog;
use App\Domain\Notifications\MedikromNotification;
use App\Domain\Notifications\Notifications\OtpCode as OtpCodeNotification;
use App\Models\User;
use App\Support\BanglaDigits;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use LogicException;

/**
 * Issues and checks 6-digit SMS codes. Every send and every check is rate limited; codes and
 * numbers are stored only as hashes.
 */
final class OtpService
{
    public const LENGTH = 6;

    public const MINUTES = 10;

    public const MAX_ATTEMPTS = 5;

    public const RESEND_SECONDS = 60;

    /** Per number and per IP address; the daily cap per number is `security.otp_sends_per_day_per_number`. */
    public const MAX_SENDS_PER_HOUR = 5;

    /** Checks per IP address in CHECK_WINDOW seconds, across all numbers. */
    public const MAX_CHECKS_PER_IP = 30;

    public const CHECK_WINDOW = 600;

    /**
     * Issues a new code for the number, replacing any earlier one for the same purpose. The SMS goes
     * only to $user; with no user (a reset for an unknown number) the code is stored but never sent,
     * so the number's answers look the same as a registered one's.
     */
    public function send(string $phone, OtpPurpose $purpose, ?User $user, ?string $ip): OtpSend
    {
        if ($user !== null && $user->phone !== $phone) {
            throw new LogicException('An OTP may only be sent to the account\'s own number.');
        }

        $phoneHash = self::hashPhone($phone);
        $refusal = $this->claimSend($phoneHash, $this->cooldownKey($phone, $purpose), $ip);

        if ($refusal !== null) {
            return $refusal;
        }

        $code = str_pad((string) random_int(0, 10 ** self::LENGTH - 1), self::LENGTH, '0', STR_PAD_LEFT);

        OtpCode::query()
            ->where('phone_hash', $phoneHash)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->where('expires_at', '>', now())
            ->update(['expires_at' => now()->subSecond()]);

        OtpCode::query()->create([
            'purpose' => $purpose,
            'phone_hash' => $phoneHash,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(self::MINUTES),
        ]);

        $user?->notify(new OtpCodeNotification($code, self::MINUTES, $user->locale ?? MedikromNotification::GUEST_LOCALE));

        return OtpSend::accepted(self::RESEND_SECONDS);
    }

    /**
     * Checks a code typed by the person (Latin or Bangla digits). A passed code is consumed.
     */
    public function verify(string $phone, OtpPurpose $purpose, string $code, ?string $ip): OtpCheck
    {
        if ($ip !== null) {
            $ipKey = 'otp:check:'.self::hashIp($ip);
            if (RateLimiter::tooManyAttempts($ipKey, self::MAX_CHECKS_PER_IP)) {
                return OtpCheck::Throttled;
            }
            RateLimiter::hit($ipKey, self::CHECK_WINDOW);
        }

        $row = OtpCode::query()
            ->where('phone_hash', self::hashPhone($phone))
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->latest('created_at')
            ->latest('id')
            ->first();

        if ($row === null || $row->expires_at->isPast()) {
            return OtpCheck::Expired;
        }

        // Claim the attempt atomically so parallel guesses cannot exceed the limit.
        $claimed = OtpCode::query()
            ->whereKey($row->id)
            ->whereNull('consumed_at')
            ->where('attempts', '<', self::MAX_ATTEMPTS)
            ->increment('attempts');

        if ($claimed === 0) {
            return OtpCheck::TooManyAttempts;
        }

        $code = BanglaDigits::toLatin(trim($code));

        if (preg_match('/^\d{'.self::LENGTH.'}$/D', $code) !== 1 || ! Hash::check($code, $row->code_hash)) {
            return $row->attempts + 1 >= self::MAX_ATTEMPTS ? OtpCheck::TooManyAttempts : OtpCheck::Invalid;
        }

        $consumed = OtpCode::query()
            ->whereKey($row->id)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        return $consumed === 1 ? OtpCheck::Passed : OtpCheck::Invalid;
    }

    /**
     * Claims the resend cooldown and one unit of every send cap with atomic increments, so parallel
     * requests cannot both pass a check before either records its send. A refused claim gives back
     * what it took. Returns null when the send may go ahead.
     */
    private function claimSend(string $phoneHash, string $cooldown, ?string $ip): ?OtpSend
    {
        if (RateLimiter::increment($cooldown, self::RESEND_SECONDS) > 1) {
            return OtpSend::wait(RateLimiter::availableIn($cooldown));
        }

        /** @var array<string, array{int, int}> $caps key => [max sends, window in seconds] */
        $caps = [
            'otp:phone:'.$phoneHash => [self::MAX_SENDS_PER_HOUR, 3600],
            'otp:phone-day:'.$phoneHash => [config()->integer('security.otp_sends_per_day_per_number'), 86400],
        ];

        if ($ip !== null) {
            $caps['otp:ip:'.self::hashIp($ip)] = [config()->integer('security.otp_sends_per_hour_per_ip'), 3600];
        }

        $claimed = [];

        foreach ($caps as $key => [$max, $window]) {
            $claimed[$key] = $window;

            if (RateLimiter::increment($key, $window) > $max) {
                foreach ($claimed as $claimedKey => $claimedWindow) {
                    RateLimiter::decrement($claimedKey, $claimedWindow);
                }
                RateLimiter::clear($cooldown);

                return OtpSend::limited(RateLimiter::availableIn($key));
            }
        }

        return null;
    }

    /** Seconds until another code may be sent to this number for this purpose. */
    public function resendIn(string $phone, OtpPurpose $purpose): int
    {
        $key = $this->cooldownKey($phone, $purpose);

        return RateLimiter::tooManyAttempts($key, 1) ? RateLimiter::availableIn($key) : 0;
    }

    public static function hashPhone(string $phone): string
    {
        return SmsLog::hashRecipient($phone);
    }

    private static function hashIp(string $ip): string
    {
        return hash_hmac('sha256', $ip, (string) config('app.key'));
    }

    private function cooldownKey(string $phone, OtpPurpose $purpose): string
    {
        return 'otp:resend:'.$purpose->value.':'.self::hashPhone($phone);
    }
}
