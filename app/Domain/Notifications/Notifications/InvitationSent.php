<?php

namespace App\Domain\Notifications\Notifications;

use App\Domain\Audit\AuditAction;
use App\Domain\Notifications\MedikromNotification;
use App\Models\User;

final class InvitationSent extends MedikromNotification
{
    public const EVENT = 'invitation.sent';

    public function __construct(
        public readonly string $workspaceName,
        public readonly string $inviterName,
        public readonly string $link,
        ?string $locale = null,
    ) {
        $this->locale = $locale;
    }

    public function event(): string
    {
        return self::EVENT;
    }

    /** @return array{workspace: string, inviter: string, link: string} */
    public function variables(): array
    {
        return ['workspace' => $this->workspaceName, 'inviter' => $this->inviterName, 'link' => $this->link];
    }

    /** The inviter's name stays out of SMS: it may be a doctor's, and the message must stay short. */
    public function smsVariables(): array
    {
        return ['workspace', 'link'];
    }

    public function secretVariables(): array
    {
        return ['link'];
    }

    /** Three Unicode segments (201 characters) fit a 60-character practice name and the 40-character token link. */
    public function maxSmsSegments(): int
    {
        return 3;
    }

    public function smsLink(): string
    {
        return $this->link;
    }

    protected function channels(object $notifiable): array
    {
        return $notifiable instanceof User ? ['database', 'mail'] : ['sms', 'mail'];
    }

    protected function mailAction(): array
    {
        return ['label' => __('notifications.events.invitation.sent.mail.action'), 'url' => $this->link];
    }

    protected function auditAction(): AuditAction
    {
        return AuditAction::NotificationInvitationSent;
    }
}
