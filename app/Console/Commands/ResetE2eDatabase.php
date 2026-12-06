<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Wipes and seeds the Playwright database, and refuses to touch anything else.
 */
#[Signature('e2e:reset')]
#[Description('Recreate the Playwright database (database/e2e.sqlite only)')]
class ResetE2eDatabase extends Command
{
    public function handle(): int
    {
        $problem = $this->problem();

        if ($problem !== null) {
            $this->error("Refusing to reset the database: {$problem}.");

            return self::FAILURE;
        }

        return $this->call('migrate:fresh', [
            '--database' => config('database.default'),
            '--seed' => true,
            '--force' => true,
        ]);
    }

    private function problem(): ?string
    {
        if (! $this->laravel->environment('e2e')) {
            return 'APP_ENV must be e2e';
        }

        if (config('database.default') !== 'e2e') {
            return 'DB_CONNECTION must be e2e';
        }

        // The resolved config already has any DB_URL merged in.
        $connection = DB::connection();
        $expected = realpath(database_path('e2e.sqlite'));
        $actual = realpath((string) $connection->getConfig('database'));

        if ($connection->getDriverName() !== 'sqlite' || $expected === false || $actual !== $expected) {
            return 'the database is not database/e2e.sqlite';
        }

        return null;
    }
}
