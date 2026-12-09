<?php

use App\Domain\Audit\AuditAction;
use App\Domain\Audit\AuditLog;
use App\Domain\Auth\Sessions\UserSession;
use App\Domain\Notifications\Sms\FakeSmsGateway;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->sms = FakeSmsGateway::install();
    $this->user = User::factory()->withPhone()->create(['phone' => '+8801712345678', 'remember_token' => 'old-token']);
});

function requestResetCode(string $phone = '01712345678'): TestResponse
{
    return test()->post(route('password.phone.send'), ['phone' => $phone]);
}

function lastSmsCode(): string
{
    $sent = test()->sms->sent();
    preg_match('/\d{6}/', end($sent)->body, $match);

    return $match[0];
}

function resetWith(string $code, string $password = 'newpass123'): TestResponse
{
    return test()->post(route('password.phone.update'), [
        'code' => $code,
        'password' => $password,
        'password_confirmation' => $password,
    ]);
}

test('a registered number gets a code and the reset form', function () {
    requestResetCode('০১৭১২৩৪৫৬৭৮')->assertRedirect(route('password.phone.edit'));

    expect($this->sms->sent())->toHaveCount(1)
        ->and($this->sms->sent()[0]->to)->toBe('+8801712345678');

    $this->get(route('password.phone.edit'))->assertOk()->assertInertia(fn ($page) => $page
        ->component('auth/reset-password-phone')
        ->where('phone', '+880*******5678'));
});

test('an unknown number gets the same response and no SMS', function () {
    requestResetCode('01799999999')
        ->assertRedirect(route('password.phone.edit'))
        ->assertSessionHas('status', __('auth.reset_phone.sent'));

    expect($this->sms->sent())->toBe([]);
});

test('the reset form without a requested code goes back to the start', function () {
    $this->get(route('password.phone.edit'))->assertRedirect(route('password.request'));
});

test('an invalid number is refused', function () {
    requestResetCode('12345')->assertSessionHasErrors('phone');
});

test('the right code sets the new password, unlocks the account and revokes every session', function () {
    $this->user->forceFill(['locked_until' => now()->addMinutes(10), 'failed_logins' => 3])->save();
    UserSession::factory()->for($this->user)->count(2)->create();
    $other = UserSession::factory()->create();

    requestResetCode();
    resetWith(lastSmsCode())->assertRedirect(route('login'))->assertSessionHas('status', __('auth.reset_phone.done'));

    $user = $this->user->fresh();
    expect(Hash::check('newpass123', $user->password))->toBeTrue()
        ->and($user->locked_until)->toBeNull()
        ->and($user->failed_logins)->toBe(0)
        ->and($user->remember_token)->not->toBe('old-token')
        ->and(UserSession::query()->where('user_id', $user->id)->count())->toBe(0)
        ->and($other->fresh())->not->toBeNull();

    $audit = AuditLog::query()->where('action', AuditAction::AuthPasswordReset)->sole();
    expect($audit->entity_id)->toBe($user->id)
        ->and($audit->metadata)->toBe(['channel' => 'sms', 'sessions_revoked' => 2]);
});

test('a successful phone reset also proves the phone', function () {
    $this->user->forceFill(['phone_verified_at' => null])->save();

    requestResetCode();
    resetWith(lastSmsCode());

    expect($this->user->fresh()->phone_verified_at)->not->toBeNull();
});

test('a wrong code changes nothing', function () {
    requestResetCode();
    $code = lastSmsCode();

    resetWith($code === '000000' ? '111111' : '000000')->assertSessionHasErrors(['code' => __('auth.otp.invalid')]);

    expect(Hash::check('password', $this->user->fresh()->password))->toBeTrue();
});

test('a code for an unknown number never works and answers like a known one', function () {
    requestResetCode('01799999999');

    foreach (range(1, 4) as $attempt) {
        resetWith('123456')->assertSessionHasErrors(['code' => __('auth.otp.invalid')]);
    }
    resetWith('123456')->assertSessionHasErrors(['code' => __('auth.otp.too_many_attempts')]);

    expect(User::query()->count())->toBe(1);
});

test('the new password must follow the password rules', function () {
    requestResetCode();

    resetWith(lastSmsCode(), 'short')->assertSessionHasErrors('password');
});

test('reset codes follow the same send limits', function () {
    requestResetCode();
    requestResetCode()->assertSessionHasErrors('phone');

    expect($this->sms->sent())->toHaveCount(1);
});

test('the reset code can be resent after 60 seconds', function () {
    requestResetCode();
    $this->travel(61)->seconds();

    $this->post(route('password.phone.resend'))->assertSessionHasNoErrors();

    expect($this->sms->sent())->toHaveCount(2);
});

test('signed-in users cannot use the phone reset', function () {
    $this->actingAs($this->user)->post(route('password.phone.send'), ['phone' => '01712345678'])
        ->assertRedirect(route('dashboard', absolute: false));
});

test('an email reset also revokes every session and is audited', function () {
    $user = User::factory()->create();
    UserSession::factory()->for($user)->create();
    $token = Password::createToken($user);

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'newpass123',
        'password_confirmation' => 'newpass123',
    ])->assertSessionHasNoErrors();

    expect(UserSession::query()->where('user_id', $user->id)->count())->toBe(0)
        ->and(AuditLog::query()->where('action', AuditAction::AuthPasswordReset)->sole()->metadata)
        ->toBe(['channel' => 'mail', 'sessions_revoked' => 1]);
});
