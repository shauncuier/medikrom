<?php

namespace App\Domain\Notifications\Sms;

use InvalidArgumentException;

final class SmsGateways
{
    /** @var array<string, class-string<SmsGateway>> */
    private const DRIVERS = [
        'log' => LogSmsGateway::class,
    ];

    public static function make(): SmsGateway
    {
        $driver = (string) config('notifications.sms.driver', 'log');

        // Allow-list: only production may use a real driver, so any other environment name (staging, qa, ...) can never message a real number.
        if ($driver !== 'log' && ! app()->isProduction()) {
            throw UnsafeSmsDriver::for($driver, (string) app()->environment());
        }

        $class = self::DRIVERS[$driver] ?? throw new InvalidArgumentException("Unknown SMS driver [{$driver}].");

        return app($class);
    }
}
