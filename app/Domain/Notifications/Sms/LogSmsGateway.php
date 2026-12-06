<?php

namespace App\Domain\Notifications\Sms;

use App\Support\Phone;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Default driver until an aggregator is chosen (D5). Writes one line with the masked number; never the body.
 */
final class LogSmsGateway implements SmsGateway
{
    public function send(SmsMessage $message): SmsResult
    {
        $messageId = 'log-'.Str::uuid7();

        Log::info('sms.log_driver', [
            'message_id' => $messageId,
            'event' => $message->event,
            'to' => Phone::mask($message->to),
            'locale' => $message->locale,
            'segments' => $message->segments,
            'sender_id' => $message->senderId,
        ]);

        return new SmsResult('log', $messageId);
    }
}
