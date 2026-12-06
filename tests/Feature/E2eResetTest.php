<?php

use App\Models\User;

// RefreshDatabase rolls back on the default connection, so put it back before teardown.
afterEach(fn () => config(['database.default' => 'sqlite']));

function e2eEnvironment(): void
{
    app()->detectEnvironment(fn () => 'e2e');
}

it('refuses to run outside the e2e environment', function () {
    $user = User::factory()->create();

    $this->artisan('e2e:reset')
        ->expectsOutputToContain('APP_ENV must be e2e')
        ->assertFailed();

    expect($user->exists())->toBeTrue()->and(User::count())->toBe(1);
});

it('refuses any connection but the e2e one', function () {
    e2eEnvironment();
    User::factory()->create();

    $this->artisan('e2e:reset')
        ->expectsOutputToContain('DB_CONNECTION must be e2e')
        ->assertFailed();

    expect(User::count())->toBe(1);
});

it('refuses an e2e connection that points somewhere else', function (array $override) {
    e2eEnvironment();
    config(['database.connections.e2e' => [...config('database.connections.e2e'), ...$override]]);
    config(['database.default' => 'e2e']);

    $this->artisan('e2e:reset')
        ->expectsOutputToContain('the database is not database/e2e.sqlite')
        ->assertFailed();
})->with([
    'other sqlite file' => [['database' => __FILE__]],
    'in memory' => [['database' => ':memory:']],
    'database url' => [['url' => 'sqlite:///'.__FILE__]],
    'other driver' => [['driver' => 'pgsql', 'url' => 'pgsql://user:secret@db.invalid:5432/prod']],
]);

it('points the e2e connection at database/e2e.sqlite with no url', function () {
    expect(config('database.connections.e2e'))
        ->driver->toBe('sqlite')
        ->url->toBeNull()
        ->database->toBe(database_path('e2e.sqlite'));
});
