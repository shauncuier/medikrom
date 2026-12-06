<?php

namespace App\Domain\Notifications\Sms;

use InvalidArgumentException;

/**
 * The message never names the number: exceptions end up in logs.
 */
final class InvalidSmsRecipient extends InvalidArgumentException
{
    public function __construct()
    {
        parent::__construct('SMS recipient is not a Bangladeshi mobile number; normalise it with App\Support\Phone first.');
    }
}
