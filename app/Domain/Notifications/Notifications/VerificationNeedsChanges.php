<?php

namespace App\Domain\Notifications\Notifications;

use App\Domain\Notifications\MedikromNotification;

/** Tells the doctor to open Settings → Verification; the admin's note stays on that page. In-app only. */
final class VerificationNeedsChanges extends MedikromNotification
{
    public const EVENT = 'doctor.verification_needs_changes';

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
        return ['database'];
    }
}
