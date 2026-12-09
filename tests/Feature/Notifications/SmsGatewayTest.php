<?php

use App\Domain\Notifications\Sms\FakeSmsGateway;
use App\Domain\Notifications\Sms\LogSmsGateway;
use App\Domain\Notifications\Sms\SmsGateway;
use App\Domain\Notifications\Sms\SmsMessage;
use App\Domain\Notifications\Sms\SmsSendFailed;
use App\Domain\Notifications\Sms\UnsafeSmsDriver;
use Illuminate\Support\Facades\Log;

function smsMessage(string $body = 'Your Medikrom code is 123456.'): SmsMessage
{
    return new SmsMessage(to: '+8801712345678', body: $body, event: 'otp.code', locale: 'en', segments: 1);
}

it('resolves the log driver by default', function () {
    expect(config('notifications.sms.driver'))->toBe('log')
        ->and(app(SmsGateway::class))->toBeInstanceOf(LogSmsGateway::class);
});

it('writes a masked line without the body or the full number', function () {
    Log::spy();

    $result = app(SmsGateway::class)->send(smsMessage());

    expect($result->provider)->toBe('log')
        ->and($result->messageId)->not->toBeEmpty();

    Log::shouldHaveReceived('info')->once()->withArgs(function (string $message, array $context) {
        $line = $message.json_encode($context);

        return $message === 'sms.log_driver'
            && $context['to'] === '+880*******5678'
            && $context['event'] === 'otp.code'
            && ! str_contains($line, '123456')
            && ! str_contains($line, '01712345678');
    });
});

it('refuses a non-log driver outside production', function (string $environment) {
    app()->detectEnvironment(fn () => $environment);
    config(['notifications.sms.driver' => 'aggregator']);
    app()->forgetInstance(SmsGateway::class);

    app(SmsGateway::class);
})->with(['local', 'testing', 'e2e', 'staging'])->throws(UnsafeSmsDriver::class);

it('refuses an unknown driver in production', function () {
    app()->detectEnvironment(fn () => 'production');
    config(['notifications.sms.driver' => 'nope']);
    app()->forgetInstance(SmsGateway::class);

    app(SmsGateway::class);
})->throws(InvalidArgumentException::class);

it('records sends and can fail with a provider error code', function () {
    $fake = FakeSmsGateway::install();

    $fake->send(smsMessage());
    $fake->failNext('PROVIDER_DOWN');

    expect(fn () => $fake->send(smsMessage()))->toThrow(SmsSendFailed::class)
        ->and($fake->sent())->toHaveCount(1)
        ->and(app(SmsGateway::class))->toBe($fake);

    try {
        $fake->failNext('PROVIDER_DOWN');
        $fake->send(smsMessage());
    } catch (SmsSendFailed $e) {
        expect($e->errorCode)->toBe('PROVIDER_DOWN')
            ->and($e->getMessage())->not->toContain('123456');
    }
});
