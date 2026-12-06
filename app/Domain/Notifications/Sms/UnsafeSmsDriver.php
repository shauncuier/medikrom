<?php

namespace App\Domain\Notifications\Sms;

use LogicException;

final class UnsafeSmsDriver extends LogicException
{
    public static function for(string $driver, string $environment): self
    {
        return new self("SMS driver [{$driver}] may not run in [{$environment}]: only the log driver may, so no real number is ever messaged.");
    }
}
