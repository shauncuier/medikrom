<?php

namespace App\Domain\Notifications\Sms;

use RuntimeException;

/**
 * Carries the provider's error code only: provider messages may echo the body or the number.
 */
final class SmsSendFailed extends RuntimeException
{
    public function __construct(public readonly string $errorCode)
    {
        parent::__construct("SMS provider error [{$errorCode}].");
    }
}
