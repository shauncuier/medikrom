<?php

namespace App\Domain\Notifications\Sms;

final readonly class SmsMessage
{
    /**
     * @param  string  $to  E.164 Bangladeshi mobile number
     * @param  string|null  $senderId  masked sender name, or null for the provider's default number
     */
    public function __construct(
        public string $to,
        public string $body,
        public string $event,
        public string $locale,
        public int $segments,
        public ?string $senderId = null,
    ) {}
}
