<?php

namespace App\Domain\Notifications\Notifications;

use App\Domain\Audit\AuditAction;
use App\Domain\Notifications\MedikromNotification;
use App\Models\User;
use DateTimeInterface;

final class OtpCode extends MedikromNotification
{
    public const EVENT = 'otp.code';

    public function __construct(
        public readonly string $code,
        public readonly int $minutes = 10,
        ?string $locale = null,
    ) {
        $this->locale = $locale;
    }

    public function event(): string
    {
        return self::EVENT;
    }

    /** @return array{code: string, minutes: int} */
    public function variables(): array
    {
        return ['code' => $this->code, 'minutes' => $this->minutes];
    }

    /** @return list<int> a code is useless after a minute or two: retry fast */
    public function backoff(): array
    {
        return [5, 15, 30];
    }

    /** No attempt after the code has expired. */
    public function retryUntil(): DateTimeInterface
    {
        return now()->addMinutes($this->minutes);
    }

    public function smsVariables(): array
    {
        return ['code', 'minutes'];
    }

    public function secretVariables(): array
    {
        return ['code'];
    }

    protected function channels(object $notifiable): array
    {
        // Codes never go to the inbox: whoever holds the session already passed the check.
        // An account with a phone gets the code by SMS only: it proves that phone, not the mailbox.
        if ($notifiable instanceof User) {
            return $notifiable->phone !== null ? ['sms'] : ['mail'];
        }

        return ['sms', 'mail'];
    }

    protected function auditAction(): AuditAction
    {
        return AuditAction::NotificationOtpSent;
    }
}
