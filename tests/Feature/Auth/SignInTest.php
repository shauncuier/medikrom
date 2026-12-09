<?php

use App\Domain\Audit\AuditAction;
use App\Domain\Audit\AuditLog;
use App\Domain\Auth\Lockout;
use App\Http\Middleware\ResolveTenant;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Testing\TestResponse;

function signIn(string $login, string $password = 'password'): TestResponse
{
    return test()->post(route('login.store'), ['login' => $login, 'password' => $password]);
}

test('users sign in with their phone in any accepted format', function (string $input) {
    $user = User::factory()->withPhone()->create(['phone' => '+8801712345678']);

    signIn($input)->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
})->with(['01712345678', '+8801712345678', '০১৭১২৩৪৫৬৭৮']);

test('users sign in with their email in any case', function () {
    $user = User::factory()->create(['email' => 'karim@example.com']);

    signIn('Karim@Example.com')->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('an unverified phone account is sent to verify after the right password', function () {
    User::factory()->unverifiedPhone()->create(['phone' => '+8801712345678']);

    signIn('01712345678');
    $this->assertAuthenticated();

    $this->get(route('dashboard'))->assertRedirect(route('phone.verify.show'));
});

test('a wrong password and an unknown account get the same message', function () {
    User::factory()->withPhone()->create(['phone' => '+8801712345678']);

    signIn('01712345678', 'wrong-password')->assertSessionHasErrors(['login' => __('auth.failed')]);
    signIn('01799999999', 'wrong-password')->assertSessionHasErrors(['login' => __('auth.failed')]);
    $this->assertGuest();
});

test('five wrong passwords lock the account for 15 minutes, even against the right password', function () {
    $user = User::factory()->withPhone()->create(['phone' => '+8801712345678']);

    foreach (range(1, 4) as $attempt) {
        signIn('01712345678', 'wrong-password')->assertSessionHasErrors(['login' => __('auth.failed')]);
    }
    signIn('01712345678', 'wrong-password')->assertSessionHasErrors(['login' => __('auth.locked', ['minutes' => 15])]);

    expect($user->fresh()->locked_until)->not->toBeNull();

    signIn('01712345678')->assertSessionHasErrors(['login' => __('auth.locked', ['minutes' => 15])]);
    $this->assertGuest();

    $this->travel(10)->minutes();
    signIn('01712345678')->assertSessionHasErrors(['login' => __('auth.locked', ['minutes' => 5])]);

    $this->travel(6)->minutes();
    signIn('01712345678')->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticatedAs($user);
    expect($user->fresh())->failed_logins->toBe(0)->locked_until->toBeNull();
});

test('a lockout is audited once, without the number', function () {
    $user = User::factory()->withPhone()->create(['phone' => '+8801712345678']);

    foreach (range(1, 6) as $attempt) {
        signIn('01712345678', 'wrong-password');
    }

    $audit = AuditLog::query()->where('action', AuditAction::SecurityLoginLocked)->sole();
    expect($audit->entity_id)->toBe($user->id)
        ->and($audit->metadata)->toBe(['failures' => 5, 'minutes' => 15])
        ->and(json_encode($audit))->not->toContain('1712345678');
});

test('a successful sign-in resets the failure count', function () {
    $user = User::factory()->create();

    signIn($user->email, 'wrong-password');
    signIn($user->email, 'wrong-password');
    signIn($user->email)->assertRedirect();

    expect($user->fresh()->failed_logins)->toBe(0);
});

test('an unknown account locks the same way, so lockouts do not reveal accounts', function () {
    foreach (range(1, 4) as $attempt) {
        signIn('nobody@example.com', 'wrong-password')->assertSessionHasErrors(['login' => __('auth.failed')]);
    }

    signIn('nobody@example.com', 'wrong-password')->assertSessionHasErrors(['login' => __('auth.locked', ['minutes' => 15])]);
    expect(AuditLog::query()->where('action', AuditAction::SecurityLoginLocked)->count())->toBe(0);
});

test('failed attempts are logged but not audited', function () {
    Log::spy();
    $user = User::factory()->create();

    signIn($user->email, 'wrong-password');

    expect(AuditLog::query()->count())->toBe(0);
    Log::shouldHaveReceived('info')->withArgs(fn (string $message, array $context) => $message === 'auth.login_failed'
        && $context === ['user_id' => $user->id]);
});

test('a successful sign-in is audited', function () {
    $user = User::factory()->create();

    signIn($user->email);

    $audit = AuditLog::query()->where('action', AuditAction::AuthLogin)->sole();
    expect($audit->actor_user_id)->toBe($user->id)
        ->and($audit->entity_id)->toBe($user->id);
});

test('the login form is limited to 10 attempts a minute per IP address', function () {
    foreach (range(1, 10) as $n) {
        signIn("person{$n}@example.com", 'wrong-password')->assertSessionHasErrors('login');
    }

    signIn('person11@example.com', 'wrong-password')->assertTooManyRequests();
});

test('logging out clears the workspace cookie and is audited', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('logout'))
        ->assertRedirect(route('home'))
        ->assertCookieExpired(ResolveTenant::COOKIE);

    $this->assertGuest();
    expect(AuditLog::query()->where('action', AuditAction::AuthLogout)->sole()->actor_user_id)->toBe($user->id);
});

test('an unknown identifier costs the same password hashing as a known one', function (string $login) {
    $dummy = Lockout::dummyHash();
    Hash::partialMock()->shouldReceive('check')->once()->with('wrong-password', $dummy)->andReturnFalse();

    signIn($login, 'wrong-password')->assertSessionHasErrors(['login' => __('auth.failed')]);
})->with(['unknown email' => 'nobody@example.com', 'unknown phone' => '01799999999', 'malformed' => 'not an identifier']);

test('the dummy hash is made once at the configured cost', function () {
    $hash = Lockout::dummyHash();

    expect(Lockout::dummyHash())->toBe($hash)
        ->and(Hash::needsRehash($hash))->toBeFalse()
        ->and(password_get_info($hash)['options']['cost'])->toBe((int) config('hashing.bcrypt.rounds'));

    config(['hashing.bcrypt.rounds' => 5]);
    Hash::forgetDrivers();
    expect(password_get_info(Lockout::dummyHash())['options']['cost'])->toBe(5);
});

test('old failures expire after 15 minutes the same way for known and unknown identifiers', function (string $login) {
    User::factory()->withPhone()->create(['phone' => '+8801712345678']);

    foreach (range(1, 4) as $attempt) {
        signIn($login, 'wrong-password')->assertSessionHasErrors(['login' => __('auth.failed')]);
    }

    $this->travel(16)->minutes();

    // The four old failures no longer count: this is failure 1 of a new window, not the fifth.
    signIn($login, 'wrong-password')->assertSessionHasErrors(['login' => __('auth.failed')]);
    foreach (range(1, 3) as $attempt) {
        signIn($login, 'wrong-password')->assertSessionHasErrors(['login' => __('auth.failed')]);
    }
    signIn($login, 'wrong-password')->assertSessionHasErrors(['login' => __('auth.locked', ['minutes' => 15])]);
})->with(['known account' => '01712345678', 'unknown account' => '01799999999']);

test('failures less than 15 minutes apart keep counting for known and unknown identifiers', function (string $login) {
    User::factory()->withPhone()->create(['phone' => '+8801712345678']);

    foreach (range(1, 4) as $attempt) {
        signIn($login, 'wrong-password')->assertSessionHasErrors(['login' => __('auth.failed')]);
        $this->travel(10)->minutes();
    }

    signIn($login, 'wrong-password')->assertSessionHasErrors(['login' => __('auth.locked', ['minutes' => 15])]);
})->with(['known account' => '01712345678', 'unknown account' => '01799999999']);

test('a locked known account and a locked unknown identifier do the same hashing work', function (string $login) {
    User::factory()->withPhone()->create(['phone' => '+8801712345678']);
    foreach (range(1, 5) as $attempt) {
        signIn($login, 'wrong-password');
    }

    $dummy = Lockout::dummyHash();
    Hash::partialMock()->shouldReceive('check')->once()->with('password', $dummy)->andReturnFalse();

    signIn($login)->assertSessionHasErrors(['login' => __('auth.locked', ['minutes' => 15])]);
})->with(['known account' => '01712345678', 'unknown account' => '01799999999']);

test('a failure count with no time of last failure has expired', function () {
    User::factory()->withPhone()->create(['phone' => '+8801712345678', 'failed_logins' => 4, 'last_failed_at' => null]);

    signIn('01712345678', 'wrong-password')->assertSessionHasErrors(['login' => __('auth.failed')]);
});

test('a parallel failure landing between the read and the write is still counted', function () {
    $user = User::factory()->withPhone()->create(['phone' => '+8801712345678', 'failed_logins' => 3, 'last_failed_at' => now()]);
    $reads = 0;
    User::retrieved(function (User $retrieved) use ($user, &$reads) {
        // Read 1 is the sign-in lookup, read 2 the failure count: another request fails right then.
        if ($retrieved->is($user) && ++$reads === 2) {
            User::query()->whereKey($user->id)->update(['failed_logins' => 4, 'last_failed_at' => now()->addSecond()]);
        }
    });

    signIn('01712345678', 'wrong-password')->assertSessionHasErrors(['login' => __('auth.locked', ['minutes' => 15])]);

    expect($user->fresh()->locked_until)->not->toBeNull()
        ->and(AuditLog::query()->where('action', AuditAction::SecurityLoginLocked)->count())->toBe(1);
});
