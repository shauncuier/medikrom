<?php

use App\Domain\Notifications\Notifications\OtpCode;
use App\Domain\Notifications\Sms\FakeSmsGateway;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

test('a phone account can confirm its password', function () {
    $user = User::factory()->withPhone()->create();

    $this->actingAs($user)->post(route('password.confirm.store'), ['password' => 'password'])
        ->assertSessionHasNoErrors();
    $this->actingAs($user)->post(route('password.confirm.store'), ['password' => 'wrong-password'])
        ->assertSessionHasErrors('password');
});

test('a phone account can save its profile without an email', function () {
    $user = User::factory()->withPhone()->create();

    $this->actingAs($user)->patch(route('profile.update'), ['name' => 'Rahima Begum', 'email' => ''])
        ->assertSessionHasNoErrors();

    expect($user->fresh())->name->toBe('Rahima Begum')->email->toBeNull();
});

test('an email account still needs its email', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->patch(route('profile.update'), ['name' => 'Rahima Begum', 'email' => ''])
        ->assertSessionHasErrors('email');
});

test('the authenticator label of a phone account is its number', function () {
    $user = User::factory()->withPhone()->create(['two_factor_secret' => encrypt('SECRET')]);

    expect(urldecode($user->twoFactorQrCodeUrl()))->toContain((string) $user->phone);
});

test('a phone account gets its codes by SMS and never by email', function () {
    $sms = FakeSmsGateway::install();
    Notification::fake();
    $user = User::factory()->withPhone()->create();

    expect((new OtpCode('123456'))->via($user))->toBe(['sms']);
    expect((new OtpCode('123456'))->via(User::factory()->create()))->toBe(['mail']);
    expect($sms->sent())->toBe([]);
});

test('an account without a phone or a verified email is not verified', function () {
    expect(User::factory()->unverified()->make()->isVerified())->toBeFalse()
        ->and(User::factory()->unverifiedPhone()->make()->isVerified())->toBeFalse()
        ->and(User::factory()->withPhone()->make()->isVerified())->toBeTrue()
        ->and(User::factory()->make()->isVerified())->toBeTrue();
});

test('the shared user prop never carries lockout state', function () {
    $user = User::factory()->withPhone()->create(['failed_logins' => 2]);

    $this->actingAs($user)->get(route('dashboard'))->assertInertia(fn ($page) => $page
        ->where('auth.user.phone', $user->phone)
        ->missing('auth.user.failed_logins')
        ->missing('auth.user.locked_until'));
});
