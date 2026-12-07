<?php

namespace App\Domain\Notifications;

use App\Domain\Audit\Audit;
use App\Domain\Audit\AuditAction;
use App\Domain\Notifications\Sms\InvalidSmsRecipient;
use App\Domain\Tenancy\TenantContext;
use App\Domain\Tenancy\Workspace;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Base for every Medikrom message. SMS and email are queued with retries; the inbox row is written at once.
 * Templates live in lang/{en,bn}/notifications.php under events.<event>.
 */
abstract class MedikromNotification extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public const TRIES = 3;

    /** Seconds before the second, third and fourth attempt. */
    public const BACKOFF = [30, 120, 600];

    /** People without an account get Bangla unless the caller chose a language. */
    public const GUEST_LOCALE = 'bn';

    public int $tries = self::TRIES;

    /** Seconds one attempt may run; kept below the queue's retry_after (90) so a slow send is never picked up twice. */
    public int $timeout = 60;

    /** Captured at dispatch: queued jobs run without the request's tenant or user. */
    public ?string $workspace = null;

    public ?string $actorId = null;

    /** Stable event id, e.g. "otp.code"; also the inbox row's type. */
    abstract public function event(): string;

    /** @return array<string, string|int> every variable any template of this event may use */
    abstract public function variables(): array;

    /** @return list<'sms'|'mail'|'database'> */
    abstract protected function channels(object $notifiable): array;

    /** @return list<string> variables allowed in the SMS: codes, serials, times, chamber name, short links */
    public function smsVariables(): array
    {
        return [];
    }

    /** @return list<string> variables never stored in the inbox */
    public function secretVariables(): array
    {
        return [];
    }

    public function maxSmsSegments(): int
    {
        return 1;
    }

    /** Appended when a production SMS has to be truncated. */
    public function smsLink(): ?string
    {
        return null;
    }

    /** @return array{label: string, url: string}|null */
    protected function mailAction(): ?array
    {
        return null;
    }

    protected function auditAction(): ?AuditAction
    {
        return null;
    }

    /** @return list<string> */
    final public function via(object $notifiable): array
    {
        $this->workspace ??= app(TenantContext::class)->workspace()?->__toString();
        $this->actorId ??= auth()->id() === null ? null : (string) auth()->id();

        $channels = $this->channels($notifiable);

        if ($notifiable instanceof AnonymousNotifiable) {
            $this->locale ??= self::GUEST_LOCALE;
            $channels = array_values(array_filter($channels, fn (string $channel) => isset($notifiable->routes[$channel])));
        }

        if (in_array('sms', $channels, true)) {
            $phone = method_exists($notifiable, 'routeNotificationFor') ? $notifiable->routeNotificationFor('sms', $this) : null;

            if (! is_string($phone) || ! Phone::isValid($phone)) {
                throw new InvalidSmsRecipient;
            }
        }

        return $channels;
    }

    /** @return array<string, string> */
    public function viaConnections(): array
    {
        return ['database' => 'sync'];
    }

    /** @return list<int> */
    public function backoff(): array
    {
        return self::BACKOFF;
    }

    public function databaseType(object $notifiable): string
    {
        return $this->event();
    }

    /** @return array{event: string, variables: array<string, string|int>} */
    public function toArray(object $notifiable): array
    {
        return [
            'event' => $this->event(),
            'variables' => array_diff_key($this->variables(), array_flip($this->secretVariables())),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject($this->template('mail.subject'))
            ->line($this->template('mail.body'));

        $action = $this->mailAction();

        return $action === null ? $message : $message->action($action['label'], $action['url']);
    }

    private function template(string $part): string
    {
        return __('notifications.events.'.$this->event().'.'.$part, $this->variables());
    }

    /**
     * Called by the sms and mail channels after the provider accepted the message.
     */
    public function delivered(object $notifiable, string $channel, string $logId): void
    {
        $action = $this->auditAction();

        if ($action === null) {
            return;
        }

        Audit::record(
            $action,
            $notifiable instanceof User ? $notifiable : null,
            ['event' => $this->event(), 'channel' => $channel, 'notification_id' => $this->id, 'log_id' => $logId],
            $this->actorId === null ? null : User::find($this->actorId),
            Workspace::parse($this->workspace),
        );
    }
}
