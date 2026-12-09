<?php

use App\Domain\Audit\AuditAction;
use App\Domain\Audit\AuditLog;
use App\Domain\Auth\Sessions\Sessions;
use App\Domain\Auth\Sessions\UserSession;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Tests\TestCase;

const CHROME_ANDROID = 'Mozilla/5.0 (Linux; Android 13; SM-A145F) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Mobile Safari/537.36';
const SAFARI_MAC = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_1) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.1 Safari/605.1.15';

beforeEach(function () {
    $this->user = User::factory()->create(['remember_token' => 'old-token']);
    $this->currentId = Str::random(40);
    UserSession::factory()->for($this->user)->create(['id' => $this->currentId, 'user_agent' => SAFARI_MAC]);
    $this->phone = UserSession::factory()->for($this->user)->create(['user_agent' => CHROME_ANDROID, 'last_activity' => now()->subHour()->getTimestamp()]);
    $this->stranger = UserSession::factory()->create();
});

/** Requests carry the current session's cookie so the page can tell "this device". */
function asCurrentDevice(): TestCase
{
    return test()->actingAs(test()->user)
        ->withCookie(config('session.cookie'), test()->currentId)
        ->withSession(['auth.password_confirmed_at' => time()]);
}

test('the sessions page lists only this user\'s sessions and marks this device', function () {
    asCurrentDevice()->get(route('sessions.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('settings/sessions')
            ->has('sessions', 2)
            ->where('sessions.0.current', true)
            ->where('sessions.0.browser', 'Safari')
            ->where('sessions.0.platform', 'macOS')
            ->where('sessions.1.current', false)
            ->where('sessions.1.browser', 'Chrome')
            ->where('sessions.1.platform', 'Android')
            ->where('sessions.1.last_active_at', fn (string $at) => now()->subHour()->toIso8601String() === $at));
});

test('session ids never reach the browser', function () {
    $response = asCurrentDevice()->get(route('sessions.index'));

    expect($response->getContent())->not->toContain($this->currentId)->not->toContain($this->phone->id);
});

test('the sessions page needs a recent password confirmation', function () {
    $this->actingAs($this->user)->get(route('sessions.index'))->assertRedirect(route('password.confirm'));
});

test('one other session can be revoked', function () {
    asCurrentDevice()->delete(route('sessions.destroy', Sessions::publicId($this->phone->id)))
        ->assertRedirect();

    expect($this->phone->fresh())->toBeNull()
        ->and(UserSession::query()->find($this->currentId))->not->toBeNull()
        ->and($this->user->fresh()->remember_token)->not->toBe('old-token');

    $audit = AuditLog::query()->where('action', AuditAction::AuthSessionRevoked)->sole();
    expect($audit->metadata)->toBe(['scope' => 'one', 'count' => 1]);
});

test('another user\'s session cannot be revoked', function () {
    asCurrentDevice()->delete(route('sessions.destroy', Sessions::publicId($this->stranger->id)))
        ->assertNotFound();

    expect($this->stranger->fresh())->not->toBeNull();
});

test('this device cannot be revoked from the list', function () {
    asCurrentDevice()->delete(route('sessions.destroy', Sessions::publicId($this->currentId)))
        ->assertNotFound();
});

test('all other sessions can be revoked at once', function () {
    UserSession::factory()->for($this->user)->create();

    asCurrentDevice()->delete(route('sessions.destroy-others'))->assertRedirect();

    expect(UserSession::query()->where('user_id', $this->user->id)->pluck('id')->all())->toBe([$this->currentId])
        ->and($this->stranger->fresh())->not->toBeNull()
        ->and(AuditLog::query()->where('action', AuditAction::AuthSessionRevoked)->sole()->metadata)
        ->toBe(['scope' => 'others', 'count' => 2]);
});

test('changing the password revokes other sessions and is audited', function () {
    asCurrentDevice()->put(route('user-password.update'), [
        'current_password' => 'password',
        'password' => 'newpass123',
        'password_confirmation' => 'newpass123',
    ])->assertSessionHasNoErrors();

    expect(UserSession::query()->where('user_id', $this->user->id)->pluck('id')->all())->toBe([$this->currentId])
        ->and($this->user->fresh()->remember_token)->not->toBe('old-token');

    expect(AuditLog::query()->where('action', AuditAction::AuthPasswordChanged)->sole()->metadata)
        ->toBe(['sessions_revoked' => 1]);
    $this->assertAuthenticatedAs($this->user);
});

test('a remembered device stays remembered with the new token after its own revocations', function (Closure $revoke) {
    $recaller = Auth::guard('web')->getRecallerName();
    asCurrentDevice()->withCookie($recaller, $this->user->id.'|old-token|hash');

    $response = $revoke();

    $token = $this->user->fresh()->remember_token;
    expect($token)->not->toBe('old-token');
    $response->assertCookie($recaller);
    expect(explode('|', (string) $response->getCookie($recaller)->getValue()))
        ->toHaveCount(3)
        ->and(explode('|', (string) $response->getCookie($recaller)->getValue())[1])->toBe($token);
})->with([
    'password change' => fn () => test()->put(route('user-password.update'), ['current_password' => 'password', 'password' => 'newpass123', 'password_confirmation' => 'newpass123']),
    'revoke one' => fn () => test()->delete(route('sessions.destroy', Sessions::publicId(test()->phone->id))),
    'revoke others' => fn () => test()->delete(route('sessions.destroy-others')),
]);

test('a device that was not remembered gets no remember-me cookie', function () {
    asCurrentDevice()->delete(route('sessions.destroy-others'))
        ->assertCookieMissing(Auth::guard('web')->getRecallerName());
});
