<?php

use App\Domain\Notifications\Notifications\OtpCode;
use App\Domain\Notifications\Sms\OutboxSmsGateway;
use App\Domain\Notifications\Sms\SmsGateway;
use App\Domain\Notifications\Sms\UnsafeSmsDriver;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;

function useSmsDriver(string $driver, string $environment): SmsGateway
{
    app()->detectEnvironment(fn () => $environment);
    config(['notifications.sms.driver' => $driver]);
    app()->forgetInstance(SmsGateway::class);

    return app(SmsGateway::class);
}

it('allows the outbox driver in local, testing and e2e', function (string $environment) {
    expect(useSmsDriver('outbox', $environment))->toBeInstanceOf(OutboxSmsGateway::class);
})->with(['local', 'testing', 'e2e']);

it('refuses the outbox driver in production and any other environment', function (string $environment) {
    useSmsDriver('outbox', $environment);
})->with(['production', 'staging'])->throws(UnsafeSmsDriver::class);

it('keeps the latest message per number readable on the dev route', function () {
    useSmsDriver('outbox', 'testing');

    Notification::route('sms', '+8801712345678')->notify(new OtpCode(code: '482915', locale: 'en'));

    $this->getJson(route('dev.sms-outbox', ['phone' => '01712345678']))
        ->assertOk()
        ->assertJsonPath('event', OtpCode::EVENT)
        ->assertJsonPath('body', fn (string $body) => str_contains($body, '482915'));

    $this->getJson(route('dev.sms-outbox', ['phone' => '01799999999']))->assertNotFound();
});

it('answers 404 on the dev route unless the outbox driver is on', function () {
    useSmsDriver('log', 'testing');

    $this->getJson(route('dev.sms-outbox', ['phone' => '01712345678']))->assertNotFound();
});

it('never registers the dev route in production', function () {
    app()->detectEnvironment(fn () => 'production');
    Route::setRoutes(new RouteCollection);

    require base_path('routes/web.php');
    Route::getRoutes()->refreshNameLookups();

    expect(Route::has('dev.sms-outbox'))->toBeFalse()
        ->and(Route::has('login'))->toBeFalse()
        ->and(Route::has('home'))->toBeTrue();
});
