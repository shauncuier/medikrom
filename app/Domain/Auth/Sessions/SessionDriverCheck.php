<?php

namespace App\Domain\Auth\Sessions;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Settings → Sessions lists and revokes rows of the database session driver; with any other
 * driver the page is empty and "sign out other devices" does nothing. Production logs a critical
 * message (at most once an hour; AppServiceProvider calls it for web requests only) instead of
 * refusing to boot, so a misconfiguration is loud without taking the site down or breaking
 * deploy-time artisan commands.
 */
final class SessionDriverCheck
{
    public const WARNED_KEY = 'sessions:driver-warning';

    public static function warnIfUntracked(): void
    {
        if (! app()->isProduction() || config('session.driver') === 'database') {
            return;
        }

        if (Cache::add(self::WARNED_KEY, true, now()->addHour())) {
            Log::critical('Settings → Sessions needs SESSION_DRIVER=database; sessions cannot be listed or revoked.', [
                'driver' => config('session.driver'),
            ]);
        }
    }
}
