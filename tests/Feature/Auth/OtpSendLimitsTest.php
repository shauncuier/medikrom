<?php

use App\Domain\Auth\Otp\OtpPurpose;
use App\Domain\Auth\Otp\OtpService;
use App\Domain\Notifications\Sms\FakeSmsGateway;
use App\Models\User;
use Illuminate\Cache\RateLimiter;
use Illuminate\Support\Facades\RateLimiter as RateLimiterFacade;

beforeEach(function () {
    $this->sms = FakeSmsGateway::install();
    $this->user = User::factory()->unverifiedPhone()->create(['phone' => '+8801712345678']);
});

/**
 * A limiter that lets a second, parallel send run right after the first request's first limiter
 * call, the moment a check-then-record implementation would let both through.
 */
function interleaveParallelSend(Closure $parallel): void
{
    $limiter = new class(app('cache')->store()) extends RateLimiter
    {
        public ?Closure $parallel = null;

        public function tooManyAttempts($key, $maxAttempts)
        {
            return $this->thenRunParallel(parent::tooManyAttempts($key, $maxAttempts));
        }

        public function increment($key, $decaySeconds = 60, $amount = 1)
        {
            return $this->thenRunParallel(parent::increment($key, $decaySeconds, $amount));
        }

        private function thenRunParallel(mixed $result): mixed
        {
            if ($this->parallel !== null) {
                $parallel = $this->parallel;
                $this->parallel = null;
                $parallel();
            }

            return $result;
        }
    };
    $limiter->parallel = $parallel;

    app()->instance(RateLimiter::class, $limiter);
    RateLimiterFacade::swap($limiter);
}

test('two parallel requests for a code send only one SMS', function () {
    $send = fn () => app(OtpService::class)->send($this->user->phone, OtpPurpose::Signup, $this->user, '127.0.0.1');
    $results = [];
    interleaveParallelSend(function () use ($send, &$results) {
        $results[] = $send();
    });

    $results[] = $send();

    expect($this->sms->sent())->toHaveCount(1)
        ->and(collect($results)->filter->sent())->toHaveCount(1);
});

test('at most ten codes a day go to one number', function () {
    foreach (range(1, 10) as $send) {
        expect(app(OtpService::class)->send($this->user->phone, OtpPurpose::Signup, $this->user, '10.0.0.'.$send)->sent())->toBeTrue();
        $this->travel(13)->minutes();
    }

    $refused = app(OtpService::class)->send($this->user->phone, OtpPurpose::Signup, $this->user, '10.0.0.99');
    expect($refused->sent())->toBeFalse()
        ->and($refused->errorKey())->toBe('auth.otp.too_many_sends')
        ->and($this->sms->sent())->toHaveCount(10);

    $this->travel(1)->days();
    expect(app(OtpService::class)->send($this->user->phone, OtpPurpose::Signup, $this->user, '10.0.0.99')->sent())->toBeTrue();
});

test('the daily cap is configurable', function () {
    config(['security.otp_sends_per_day_per_number' => 2]);

    foreach (range(1, 2) as $send) {
        expect(app(OtpService::class)->send($this->user->phone, OtpPurpose::Signup, $this->user, '10.0.0.1')->sent())->toBeTrue();
        $this->travel(61)->seconds();
    }

    expect(app(OtpService::class)->send($this->user->phone, OtpPurpose::Signup, $this->user, '10.0.0.1')->sent())->toBeFalse();
});

test('one IP address gets five codes an hour across numbers by default, and the cap is configurable', function (?int $configured, int $allowed) {
    if ($configured !== null) {
        config(['security.otp_sends_per_hour_per_ip' => $configured]);
    }

    foreach (range(1, $allowed) as $send) {
        expect(app(OtpService::class)->send(sprintf('+88017120000%02d', $send), OtpPurpose::Signup, null, '10.0.0.7')->sent())->toBeTrue();
    }

    expect(app(OtpService::class)->send('+8801712000099', OtpPurpose::Signup, null, '10.0.0.7')->sent())->toBeFalse();
})->with(['default' => [null, 5], 'raised' => [8, 8]]);

test('a refused send does not use up the other limits or the resend wait', function () {
    config(['security.otp_sends_per_day_per_number' => 1]);
    $other = User::factory()->unverifiedPhone()->create(['phone' => '+8801712345679']);

    app(OtpService::class)->send($this->user->phone, OtpPurpose::Signup, $this->user, '10.0.0.1');
    $this->travel(61)->seconds();

    foreach (range(1, 6) as $attempt) {
        expect(app(OtpService::class)->send($this->user->phone, OtpPurpose::Signup, $this->user, '10.0.0.1')->sent())->toBeFalse();
    }

    // Only the one real send counts against the IP address: four more numbers may still get a code.
    foreach (range(1, 4) as $n) {
        $user = User::factory()->unverifiedPhone()->create(['phone' => '+880170000000'.$n]);
        expect(app(OtpService::class)->send($user->phone, OtpPurpose::Signup, $user, '10.0.0.1')->sent())->toBeTrue();
    }
    expect(app(OtpService::class)->resendIn($this->user->phone, OtpPurpose::Signup))->toBe(0)
        ->and(app(OtpService::class)->send($other->phone, OtpPurpose::Signup, $other, '10.0.0.1')->sent())->toBeFalse();
});
