<?php

namespace App\Domain\Notifications\Notifications;

use App\Domain\Notifications\MedikromNotification;
use App\Models\User;

/** Tells the doctor they are verified: in-app, plus SMS (or email for email-only accounts). No details. */
final class VerificationApproved extends MedikromNotification
{
    public const EVENT = 'doctor.verification_approved';

    public function event(): string
    {
        return self::EVENT;
    }

    /** @return array{} */
    public function variables(): array
    {
        return [];
    }

    protected function channels(object $notifiable): array
    {
        return $notifiable instanceof User && $notifiable->phone !== null ? ['database', 'sms'] : ['database', 'mail'];
    }
}
