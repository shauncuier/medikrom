<?php

use App\Domain\Auth\Otp\OtpCode;
use App\Domain\Auth\Otp\OtpPurpose;
use App\Domain\Notifications\Sms\FakeSmsGateway;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->sms = FakeSmsGateway::install();
});

function signUp(array $overrides = []): TestResponse
{
    return test()->post(route('register.store'), [
        'name' => 'Karim Uddin',
        'login' => '01712345678',
        'password' => 'secret123',
        'password_confirmation' => 'secret123',
        ...$overrides,
    ]);
}

test('a phone sign-up creates an unverified account, texts a code and sends the user to verify', function () {
    signUp()->assertRedirect(route('dashboard', absolute: false));

    $user = User::query()->sole();
    expect($user->phone)->toBe('+8801712345678')
        ->and($user->email)->toBeNull()
        ->and($user->phone_verified_at)->toBeNull();
    $this->assertAuthenticatedAs($user);

    expect($this->sms->sent())->toHaveCount(1)
        ->and($this->sms->sent()[0]->to)->toBe('+8801712345678')
        ->and($this->sms->sent()[0]->body)->toMatch('/\d{6}/');

    $this->get(route('dashboard'))->assertRedirect(route('phone.verify.show'));
});

test('the code is stored hashed, never raw', function () {
    signUp();

    preg_match('/\d{6}/', $this->sms->sent()[0]->body, $match);
    $row = OtpCode::query()->sole();

    expect($row->purpose)->toBe(OtpPurpose::Signup)
        ->and($row->code_hash)->not->toContain($match[0])
        ->and($row->phone_hash)->not->toContain('1712345678')
        ->and($row->expires_at->diffInMinutes(now(), true))->toEqualWithDelta(10, 0.1);
});

test('the phone field accepts +880 and Bangla digits', function (string $input) {
    signUp(['login' => $input])->assertSessionHasNoErrors();

    expect(User::query()->sole()->phone)->toBe('+8801712345678');
})->with(['+8801712345678', '০১৭১২৩৪৫৬৭৮', '01712-345678']);

test('an email sign-up uses the email verification link and sends no SMS', function () {
    Notification::fake();

    signUp(['login' => 'Karim@Example.com'])->assertRedirect(route('dashboard', absolute: false));

    $user = User::query()->sole();
    expect($user->email)->toBe('karim@example.com')
        ->and($user->phone)->toBeNull();
    Notification::assertSentTo($user, VerifyEmail::class);
    expect(OtpCode::query()->count())->toBe(0);

    $this->get(route('dashboard'))->assertRedirect(route('verification.notice'));
});

test('a value that is neither a mobile number nor an email is refused', function (string $input) {
    signUp(['login' => $input])->assertSessionHasErrors(['login' => __('auth.identifier_invalid')]);

    $this->assertGuest();
})->with(['12345', '02-9876543', 'not an email']);

test('a registered phone or email gets the same generic message', function (string $existing, string $input) {
    User::factory()->create(str_contains($existing, '@') ? ['email' => $existing] : ['phone' => $existing]);

    signUp(['login' => $input])->assertSessionHasErrors(['login' => __('auth.already_registered')]);

    expect(User::query()->count())->toBe(1);
    $this->assertGuest();
})->with([
    'same phone, other format' => ['+8801712345678', '০১৭১২৩৪৫৬৭৮'],
    'same email, other case' => ['karim@example.com', 'KARIM@example.com'],
]);

test('passwords need 8 to 128 characters with a letter and a number', function (string $password) {
    signUp(['password' => $password, 'password_confirmation' => $password])->assertSessionHasErrors('password');
})->with(['short1', 'onlyletters', '12345678', str_repeat('a1', 65)]);

test('sign-up keeps the guest language for the account and the SMS', function () {
    $this->withCookie('df_locale', 'en');
    signUp();

    expect(User::query()->sole()->locale)->toBe('en')
        ->and($this->sms->sent()[0]->locale)->toBe('en');
});

test('the SMS is in Bangla when the guest never chose a language', function () {
    signUp();

    expect($this->sms->sent()[0]->locale)->toBe('bn');
});

test('a number held by an account nobody verified for a day is freed for a new sign-up', function () {
    $stale = User::factory()->unverifiedPhone()->create(['phone' => '+8801712345678', 'created_at' => now()->subHours(25)]);

    signUp()->assertSessionHasNoErrors()->assertRedirect(route('dashboard', absolute: false));

    $user = User::query()->sole();
    expect($user->id)->not->toBe($stale->id)
        ->and($user->phone)->toBe('+8801712345678')
        ->and($user->name)->toBe('Karim Uddin');
    $this->assertAuthenticatedAs($user);
});

test('a number stays taken while its account is verified, recent or in a workspace', function (Closure $holder) {
    $holder();

    signUp()->assertSessionHasErrors(['login' => __('auth.already_registered')]);

    expect(User::query()->where('phone', '+8801712345678')->sole()->created_at->isBefore(now()->subHour()))->toBeTrue();
})->with([
    'unverified for less than a day' => fn () => User::factory()->unverifiedPhone()->create(['phone' => '+8801712345678', 'created_at' => now()->subHours(23)]),
    'verified' => fn () => User::factory()->withPhone()->create(['phone' => '+8801712345678', 'created_at' => now()->subDays(3)]),
    'unverified but a practice member' => fn () => joinPractice(User::factory()->unverifiedPhone()->create(['phone' => '+8801712345678', 'created_at' => now()->subDays(3)])),
]);

test('sign-up is limited to 5 attempts a minute per IP address', function () {
    foreach (range(1, 5) as $n) {
        signUp(['login' => "person{$n}@example.com", 'password' => 'short'])->assertSessionHasErrors('password');
    }

    signUp(['login' => 'person6@example.com'])->assertTooManyRequests();
    expect(User::query()->count())->toBe(0);
});

test('the sign-up limit is configurable', function () {
    config(['security.register_attempts_per_minute' => 1]);

    signUp(['login' => 'person1@example.com', 'password' => 'short']);

    signUp(['login' => 'person2@example.com'])->assertTooManyRequests();
});
