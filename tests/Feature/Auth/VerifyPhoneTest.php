<?php

use App\Domain\Audit\AuditAction;
use App\Domain\Audit\AuditLog;
use App\Domain\Auth\Otp\OtpPurpose;
use App\Domain\Auth\Otp\OtpService;
use App\Domain\Notifications\Sms\FakeSmsGateway;
use App\Models\User;
use App\Support\BanglaDigits;

beforeEach(function () {
    $this->sms = FakeSmsGateway::install();
    $this->user = User::factory()->unverifiedPhone()->create(['phone' => '+8801712345678']);
});

function sendSignupCode(User $user): string
{
    app(OtpService::class)->send($user->phone, OtpPurpose::Signup, $user, '127.0.0.1');

    $sent = test()->sms->sent();
    preg_match('/\d{6}/', end($sent)->body, $match);

    return $match[0];
}

test('the verify page shows the masked number and when a new code may be sent', function () {
    sendSignupCode($this->user);

    $this->actingAs($this->user)->get(route('phone.verify.show'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('auth/verify-phone')
            ->where('phone', '+880*******5678')
            ->where('resendIn', fn (int $seconds) => $seconds > 55 && $seconds <= 60));
});

test('verified users are sent on from the verify page', function () {
    $user = User::factory()->withPhone()->create();

    $this->actingAs($user)->get(route('phone.verify.show'))->assertRedirect(route('dashboard', absolute: false));
});

test('the right code verifies the phone and signs the user in', function () {
    $code = sendSignupCode($this->user);

    $this->actingAs($this->user)->post(route('phone.verify.store'), ['code' => $code])
        ->assertRedirect(route('dashboard', absolute: false));

    expect($this->user->fresh()->phone_verified_at)->not->toBeNull();
    $this->get(route('dashboard'))->assertOk();

    $audit = AuditLog::query()->where('action', AuditAction::AuthPhoneVerified)->sole();
    expect($audit->entity_id)->toBe($this->user->id)
        ->and(json_encode($audit->metadata))->not->toContain($code)->not->toContain('5678');
});

test('the code may be typed in Bangla digits', function () {
    $code = sendSignupCode($this->user);

    $this->actingAs($this->user)->post(route('phone.verify.store'), ['code' => BanglaDigits::toBangla($code)])
        ->assertSessionHasNoErrors();

    expect($this->user->fresh()->phone_verified_at)->not->toBeNull();
});

test('a wrong code is refused', function () {
    $code = sendSignupCode($this->user);
    $wrong = $code === '000000' ? '111111' : '000000';

    $this->actingAs($this->user)->post(route('phone.verify.store'), ['code' => $wrong])
        ->assertSessionHasErrors(['code' => __('auth.otp.invalid')]);

    expect($this->user->fresh()->phone_verified_at)->toBeNull();
});

test('an expired code is refused', function () {
    $code = sendSignupCode($this->user);
    $this->travel(11)->minutes();

    $this->actingAs($this->user)->post(route('phone.verify.store'), ['code' => $code])
        ->assertSessionHasErrors(['code' => __('auth.otp.expired')]);

    expect($this->user->fresh()->phone_verified_at)->toBeNull();
});

test('after five wrong codes even the right one is refused', function () {
    $code = sendSignupCode($this->user);
    $wrong = $code === '000000' ? '111111' : '000000';

    foreach (range(1, 4) as $attempt) {
        $this->actingAs($this->user)->post(route('phone.verify.store'), ['code' => $wrong])
            ->assertSessionHasErrors(['code' => __('auth.otp.invalid')]);
    }
    $this->actingAs($this->user)->post(route('phone.verify.store'), ['code' => $wrong])
        ->assertSessionHasErrors(['code' => __('auth.otp.too_many_attempts')]);

    $this->actingAs($this->user)->post(route('phone.verify.store'), ['code' => $code])
        ->assertSessionHasErrors(['code' => __('auth.otp.too_many_attempts')]);
    expect($this->user->fresh()->phone_verified_at)->toBeNull();
});

test('a used code cannot be used again', function () {
    $code = sendSignupCode($this->user);

    expect(app(OtpService::class)->verify($this->user->phone, OtpPurpose::Signup, $code, '127.0.0.1')->passed())->toBeTrue()
        ->and(app(OtpService::class)->verify($this->user->phone, OtpPurpose::Signup, $code, '127.0.0.1')->passed())->toBeFalse();
});

test('a code for one purpose does not work for another', function () {
    $code = sendSignupCode($this->user);

    expect(app(OtpService::class)->verify($this->user->phone, OtpPurpose::Reset, $code, '127.0.0.1')->passed())->toBeFalse();
});

test('resending waits 60 seconds and replaces the old code', function () {
    $old = sendSignupCode($this->user);

    $this->actingAs($this->user)->post(route('phone.verify.resend'))
        ->assertSessionHasErrors('code');
    expect($this->sms->sent())->toHaveCount(1);

    $this->travel(61)->seconds();
    $this->actingAs($this->user)->post(route('phone.verify.resend'))->assertSessionHasNoErrors();
    expect($this->sms->sent())->toHaveCount(2);

    $this->actingAs($this->user)->post(route('phone.verify.store'), ['code' => $old]);
    expect($this->user->fresh()->phone_verified_at)->toBeNull();
});

test('at most five codes an hour go to one phone', function () {
    foreach (range(1, 5) as $send) {
        expect(app(OtpService::class)->send($this->user->phone, OtpPurpose::Signup, $this->user, '10.0.0.'.$send)->sent())->toBeTrue();
        $this->travel(61)->seconds();
    }

    expect(app(OtpService::class)->send($this->user->phone, OtpPurpose::Signup, $this->user, '10.0.0.9')->sent())->toBeFalse()
        ->and($this->sms->sent())->toHaveCount(5);

    $this->travel(1)->hours();
    expect(app(OtpService::class)->send($this->user->phone, OtpPurpose::Signup, $this->user, '10.0.0.9')->sent())->toBeTrue();
});

test('at most five codes an hour go out from one IP address', function () {
    foreach (range(1, 5) as $n) {
        $user = User::factory()->unverifiedPhone()->create(['phone' => '+88017000000'.str_pad((string) $n, 2, '0', STR_PAD_LEFT)]);
        expect(app(OtpService::class)->send($user->phone, OtpPurpose::Signup, $user, '10.0.0.1')->sent())->toBeTrue();
    }

    expect(app(OtpService::class)->send($this->user->phone, OtpPurpose::Signup, $this->user, '10.0.0.1')->sent())->toBeFalse();
});

test('the verify routes need a signed-in user', function () {
    $this->get(route('phone.verify.show'))->assertRedirect(route('login'));
    $this->post(route('phone.verify.store'), ['code' => '123456'])->assertRedirect(route('login'));
});

test('a malformed code is a validation error', function () {
    $this->actingAs($this->user)->post(route('phone.verify.store'), ['code' => '12ab'])
        ->assertSessionHasErrors('code');
});

test('the otp sent audit row carries no number or code', function () {
    $code = sendSignupCode($this->user);

    $audit = AuditLog::query()->where('action', AuditAction::NotificationOtpSent)->sole();
    expect($audit->metadata['channel'])->toBe('sms')
        ->and(json_encode($audit->metadata))->not->toContain($code)->not->toContain('1712345678');
});
