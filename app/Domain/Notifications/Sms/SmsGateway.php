<?php

namespace App\Domain\Notifications\Sms;

interface SmsGateway
{
    /**
     * @throws SmsSendFailed when the provider refuses or cannot be reached
     */
    public function send(SmsMessage $message): SmsResult;
}
