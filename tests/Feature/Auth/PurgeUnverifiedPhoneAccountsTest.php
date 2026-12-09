<?php

use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;

test('phone accounts nobody verified for a day are purged, everyone else is kept', function () {
    $stale = User::factory()->unverifiedPhone()->create(['created_at' => now()->subHours(25)]);
    $recent = User::factory()->unverifiedPhone()->create(['created_at' => now()->subHours(23)]);
    $verified = User::factory()->withPhone()->create(['created_at' => now()->subDays(3)]);
    $member = User::factory()->unverifiedPhone()->create(['created_at' => now()->subDays(3)]);
    joinOrganization($member);
    $emailOnly = User::factory()->unverified()->create(['created_at' => now()->subDays(3)]);

    $this->artisan('users:purge-unverified-phones')->assertSuccessful();

    expect($stale->fresh())->toBeNull()
        ->and($recent->fresh())->not->toBeNull()
        ->and($verified->fresh())->not->toBeNull()
        ->and($member->fresh())->not->toBeNull()
        ->and($emailOnly->fresh())->not->toBeNull();
});

test('the purge runs daily', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event) => str_contains((string) $event->command, 'users:purge-unverified-phones'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('0 0 * * *');
});
