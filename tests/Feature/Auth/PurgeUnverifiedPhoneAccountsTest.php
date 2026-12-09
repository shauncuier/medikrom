<?php

use App\Domain\Audit\AuditAction;
use App\Domain\Audit\AuditLog;
use App\Domain\Notifications\Sms\FakeSmsGateway;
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

test('each purged account is audited without its number', function () {
    $stale = User::factory()->unverifiedPhone()->create(['phone' => '+8801712345678', 'created_at' => now()->subHours(25)]);

    $this->artisan('users:purge-unverified-phones')->assertSuccessful();

    $audit = AuditLog::query()->where('action', AuditAction::UserUnverifiedPhonePurged)->sole();
    expect($audit->entity_id)->toBe($stale->id)
        ->and($audit->metadata)->toBe(['trigger' => 'schedule'])
        ->and(json_encode($audit))->not->toContain('1712345678');
});

test('an account verified after the purge read it is not deleted', function () {
    $user = User::factory()->unverifiedPhone()->create(['created_at' => now()->subHours(25)]);
    verifyWhenRead($user);

    $this->artisan('users:purge-unverified-phones')->assertSuccessful();

    expect($user->fresh())->not->toBeNull()
        ->and(AuditLog::query()->where('action', AuditAction::UserUnverifiedPhonePurged)->count())->toBe(0);
});

test('an account verified after sign-up read it as stale keeps its number', function () {
    FakeSmsGateway::install();
    $user = User::factory()->unverifiedPhone()->create(['phone' => '+8801712345678', 'created_at' => now()->subHours(25)]);
    verifyWhenRead($user);

    $this->post(route('register.store'), [
        'name' => 'Karim Uddin',
        'login' => '01712345678',
        'password' => 'secret123',
        'password_confirmation' => 'secret123',
    ])->assertSessionHasErrors(['login' => __('auth.already_registered')]);

    expect($user->fresh())->not->toBeNull();
});

test('a stale account replaced by a sign-up is audited', function () {
    FakeSmsGateway::install();
    $stale = User::factory()->unverifiedPhone()->create(['phone' => '+8801712345678', 'created_at' => now()->subHours(25)]);

    $this->post(route('register.store'), [
        'name' => 'Karim Uddin',
        'login' => '01712345678',
        'password' => 'secret123',
        'password_confirmation' => 'secret123',
    ])->assertSessionHasNoErrors();

    expect(AuditLog::query()->where('action', AuditAction::UserUnverifiedPhonePurged)->sole())
        ->entity_id->toBe($stale->id)
        ->metadata->toBe(['trigger' => 'signup']);
});

/** The owner enters their SMS code right after the stale account was read, before it is deleted. */
function verifyWhenRead(User $user): void
{
    User::retrieved(function (User $retrieved) use ($user) {
        if ($retrieved->is($user)) {
            User::query()->whereKey($user->id)->update(['phone_verified_at' => now()]);
        }
    });
}
