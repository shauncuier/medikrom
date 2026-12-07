<?php

namespace App\Domain\Notifications\Channels;

use App\Domain\Notifications\Logs\DeliveryStatus;
use App\Domain\Notifications\Logs\EmailLog;
use App\Domain\Notifications\MedikromNotification;
use Illuminate\Mail\SentMessage;
use Illuminate\Notifications\Channels\MailChannel;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;
use Throwable;

/**
 * Laravel's mail channel plus an email_logs row (no body, hashed address) for every notification mail.
 */
final class LoggedMailChannel extends MailChannel
{
    /**
     * @param  mixed  $notifiable
     */
    public function send($notifiable, Notification $notification): ?SentMessage
    {
        $email = self::firstAddress(is_object($notifiable) && method_exists($notifiable, 'routeNotificationFor') ? $notifiable->routeNotificationFor('mail', $notification) : null);

        if ($email === null) {
            return parent::send($notifiable, $notification);
        }

        $medikrom = $notification instanceof MedikromNotification ? $notification : null;

        $log = EmailLog::open(
            (string) $notification->id,
            $medikrom?->event() ?? 'laravel.'.Str::snake(class_basename($notification)),
            $email,
            app()->getLocale(),
            $medikrom?->workspace,
        );

        if ($log->status === DeliveryStatus::Sent) {
            return null;
        }

        try {
            $sent = parent::send($notifiable, $notification);
        } catch (Throwable $e) {
            $log->recordFailure(class_basename($e), $notification);

            throw $e;
        }

        // The message is out: a bookkeeping failure must not make the queue resend it.
        try {
            $log->markSent($sent?->getMessageId());
            $medikrom?->delivered($notifiable, 'mail', $log->id);
        } catch (Throwable $e) {
            report($e);
        }

        return $sent;
    }

    private static function firstAddress(mixed $route): ?string
    {
        if (is_string($route)) {
            return $route === '' ? null : $route;
        }

        if (! is_array($route) || $route === []) {
            return null;
        }

        $key = array_key_first($route);

        return is_string($key) ? $key : (is_string($route[$key]) ? $route[$key] : null);
    }
}
