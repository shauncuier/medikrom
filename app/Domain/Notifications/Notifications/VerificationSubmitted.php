<?php

namespace App\Domain\Notifications\Notifications;

use App\Domain\Notifications\MedikromNotification;

/** Tells super admins a doctor's documents wait for review. In-app only. */
final class VerificationSubmitted extends MedikromNotification
{
    public const EVENT = 'doctor.verification_submitted';

    public function __construct(public readonly string $doctorName) {}

    public function event(): string
    {
        return self::EVENT;
    }

    /** @return array{doctor: string} */
    public function variables(): array
    {
        return ['doctor' => $this->doctorName];
    }

    protected function channels(object $notifiable): array
    {
        return ['database'];
    }
}
