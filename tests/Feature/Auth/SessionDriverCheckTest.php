<?php

use App\Domain\Auth\Sessions\SessionDriverCheck;
use Illuminate\Support\Facades\Log;

beforeEach(function () {
    Log::spy();
});

test('production logs a critical message at most once an hour when sessions are not in the database', function () {
    app()->detectEnvironment(fn () => 'production');
    config(['session.driver' => 'file']);

    SessionDriverCheck::warnIfUntracked();
    SessionDriverCheck::warnIfUntracked();

    Log::shouldHaveReceived('critical')->once()->withArgs(fn (string $message, array $context) => str_contains($message, 'SESSION_DRIVER=database')
        && $context === ['driver' => 'file']);

    $this->travel(61)->minutes();
    SessionDriverCheck::warnIfUntracked();
    Log::shouldHaveReceived('critical')->twice();
});

test('nothing is logged with the database driver or outside production', function (string $environment, string $driver) {
    app()->detectEnvironment(fn () => $environment);
    config(['session.driver' => $driver]);

    SessionDriverCheck::warnIfUntracked();

    Log::shouldNotHaveReceived('critical');
})->with([
    'production, database' => ['production', 'database'],
    'local, file' => ['local', 'file'],
]);
