<?php

namespace App\Domain\Notifications\Notifications;

use App\Domain\Audit\AuditAction;
use App\Domain\Notifications\MedikromNotification;
use App\Models\User;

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
        return $notifiable instanceof User ? ['mail'] : ['sms', 'mail'];
    }

    protected function auditAction(): AuditAction
    {
        return AuditAction::NotificationOtpSent;
    }
}
