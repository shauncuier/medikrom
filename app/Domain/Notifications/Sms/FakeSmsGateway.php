<?php

namespace App\Domain\Notifications\Sms;

use Illuminate\Support\Str;

/**
 * Test double: keeps sent messages in memory and can fail the next sends with a provider code.
 */
final class FakeSmsGateway implements SmsGateway
{
    /** @var list<SmsMessage> */
    private array $sent = [];

    /** @var list<string> */
    private array $failures = [];

    public static function install(): self
    {
        $fake = new self;
        app()->instance(SmsGateway::class, $fake);

        return $fake;
    }

    public function send(SmsMessage $message): SmsResult
    {
        $failure = array_shift($this->failures);

        if ($failure !== null) {
            throw new SmsSendFailed($failure);
        }

        $this->sent[] = $message;

        return new SmsResult('fake', 'fake-'.Str::uuid7());
    }

    public function failNext(string $errorCode, int $times = 1): self
    {
        array_push($this->failures, ...array_fill(0, $times, $errorCode));

        return $this;
    }

    /** @return list<SmsMessage> */
    public function sent(): array
    {
        return $this->sent;
    }
}
