<?php

namespace App\Domain\Notifications\Sms;

use InvalidArgumentException;

final class SmsGateways
{
    /** Only the log driver may run here, so local, test and e2e runs can never message a real number. */
    private const LOG_ONLY_ENVIRONMENTS = ['local', 'testing', 'e2e'];

    /** @var array<string, class-string<SmsGateway>> */
    private const DRIVERS = [
        'log' => LogSmsGateway::class,
    ];

    public static function make(): SmsGateway
    {
        $driver = (string) config('notifications.sms.driver', 'log');

        if ($driver !== 'log' && app()->environment(self::LOG_ONLY_ENVIRONMENTS)) {
            throw UnsafeSmsDriver::for($driver, (string) app()->environment());
        }

        $class = self::DRIVERS[$driver] ?? throw new InvalidArgumentException("Unknown SMS driver [{$driver}].");

        return app($class);
    }
}
