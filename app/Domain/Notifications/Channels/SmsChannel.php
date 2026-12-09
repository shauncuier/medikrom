<?php

namespace App\Domain\Notifications\Channels;

use App\Domain\Notifications\Logs\DeliveryStatus;
use App\Domain\Notifications\Logs\SmsLog;
use App\Domain\Notifications\MedikromNotification;
use App\Domain\Notifications\Sms\InvalidSmsRecipient;
use App\Domain\Notifications\Sms\SmsGateway;
use App\Domain\Notifications\Sms\SmsMessage;
use App\Domain\Notifications\Sms\SmsResult;
use App\Domain\Notifications\Sms\SmsSendFailed;
use App\Domain\Notifications\SmsContentGuard;
use App\Support\Phone;
use Illuminate\Notifications\Notification;
use LogicException;
use Throwable;

final class SmsChannel
{
    public function send(object $notifiable, Notification $notification): ?SmsResult
    {
        if (! $notification instanceof MedikromNotification) {
            throw new LogicException('Only Medikrom notifications may use the sms channel: they declare the SMS-safe variables.');
        }

        $route = method_exists($notifiable, 'routeNotificationFor') ? $notifiable->routeNotificationFor('sms', $notification) : null;

        if ($route === null || $route === '') {
            return null;
        }

        $phone = is_string($route) ? Phone::normalize($route) : null;

        if ($phone === null) {
            throw new InvalidSmsRecipient;
        }

        // The sender has switched the app to the recipient's language for this send.
        $locale = app()->getLocale();
        $sms = SmsContentGuard::render($notification, $locale);
        $gateway = app(SmsGateway::class);
        $notificationId = (string) $notification->id;

        $log = SmsLog::open($notificationId, $notification->event(), $phone, $locale, $sms->segments, self::provider($gateway), $notification->workspace);

        if ($log->status === DeliveryStatus::Sent) {
            return null;
        }

        try {
            $result = $gateway->send(new SmsMessage(
                to: $phone,
                body: $sms->body,
                event: $notification->event(),
                locale: $locale,
                segments: $sms->segments,
                senderId: config('notifications.sms.sender_id'),
            ));
        } catch (Throwable $e) {
            $log->recordFailure($e instanceof SmsSendFailed ? $e->errorCode : class_basename($e), $notification);

            throw $e;
        }

        // The message is out: a bookkeeping failure must not make the queue resend it.
        try {
            $log->forceFill(['provider' => $result->provider])->markSent($result->messageId);
            $notification->delivered($notifiable, 'sms', $log->id);
        } catch (Throwable $e) {
            report($e);
        }

        return $result;
    }

    private static function provider(SmsGateway $gateway): string
    {
        return strtolower(str_replace('SmsGateway', '', class_basename($gateway))) ?: 'unknown';
    }
}
