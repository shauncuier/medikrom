<?php

namespace App\Domain\Notifications\Sms;

use App\Domain\Notifications\Logs\SmsLog;
use App\Support\Phone;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Local and e2e driver: keeps the latest message per number in the cache for 10 minutes so a
 * developer or the Playwright suite can read an OTP (GET /dev/sms-outbox). Sends nothing.
 * SmsGateways refuses it outside local, testing and e2e, so it can never run in production.
 */
final class OutboxSmsGateway implements SmsGateway
{
    public const TTL_MINUTES = 10;

    public function send(SmsMessage $message): SmsResult
    {
        $messageId = 'outbox-'.Str::uuid7();

        Cache::put(self::key($message->to), [
            'message_id' => $messageId,
            'event' => $message->event,
            'locale' => $message->locale,
            'body' => $message->body,
        ], now()->addMinutes(self::TTL_MINUTES));

        return new SmsResult('outbox', $messageId);
    }

    /** @return array{message_id: string, event: string, locale: string, body: string}|null */
    public static function latest(string $phone): ?array
    {
        $normalized = Phone::normalize($phone);
        $message = $normalized === null ? null : Cache::get(self::key($normalized));

        if (! is_array($message)) {
            return null;
        }

        $fields = [];
        foreach (['message_id', 'event', 'locale', 'body'] as $field) {
            if (! isset($message[$field]) || ! is_string($message[$field])) {
                return null;
            }
            $fields[$field] = $message[$field];
        }

        return $fields;
    }

    private static function key(string $phone): string
    {
        return 'sms-outbox:'.SmsLog::hashRecipient($phone);
    }
}
