<?php

namespace App\Domain\Notifications\Sms;

use InvalidArgumentException;

final class SmsGateways
{
    /** @var array<string, class-string<SmsGateway>> */
    private const DRIVERS = [
        'log' => LogSmsGateway::class,
        'outbox' => OutboxSmsGateway::class,
    ];

    /** Drivers that only keep messages for developers; never allowed in production. */
    private const DEVELOPMENT_DRIVERS = ['outbox'];

    private const DEVELOPMENT_ENVIRONMENTS = ['local', 'testing', 'e2e'];

    public static function make(): SmsGateway
    {
        $driver = (string) config('notifications.sms.driver', 'log');
        $environment = (string) app()->environment();

        if (in_array($driver, self::DEVELOPMENT_DRIVERS, true)) {
            // The outbox exposes message bodies (OTPs) to anyone who can reach the dev route.
            if (! app()->environment(self::DEVELOPMENT_ENVIRONMENTS)) {
                throw UnsafeSmsDriver::developmentOnly($driver, $environment);
            }
        } elseif ($driver !== 'log' && ! app()->isProduction()) {
            // Allow-list: only production may use a real driver, so any other environment name (staging, qa, ...) can never message a real number.
            throw UnsafeSmsDriver::for($driver, $environment);
        }

        $class = self::DRIVERS[$driver] ?? throw new InvalidArgumentException("Unknown SMS driver [{$driver}].");

        return app($class);
    }
}
