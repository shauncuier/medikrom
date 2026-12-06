<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;

test('component sheet renders in testing', function () {
    $this->get('/dev/components')->assertOk()->assertInertia(fn ($page) => $page
        ->component('dev/components')
        ->where('strings.title', 'Component sheet'));

    $this->withCookie('df_locale', 'bn')->get('/dev/components')->assertInertia(fn ($page) => $page
        ->where('strings.title', 'কম্পোনেন্ট শিট'));

    expect(route('dev.components', absolute: false))->toBe('/dev/components');
});

test('component sheet is absent in production', function () {
    // Routes are registered at boot, so flipping the environment on the running test app would prove
    // nothing. Boot a second application with APP_ENV=production instead, then restore the real value.
    $previous = [$_SERVER['APP_ENV'] ?? null, $_ENV['APP_ENV'] ?? null];
    $_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = 'production';

    try {
        $app = require base_path('bootstrap/app.php');
        $app->make(Kernel::class)->bootstrap();

        expect($app->environment('production'))->toBeTrue()
            ->and($app['router']->has('dev.components'))->toBeFalse();

        $response = $app->handle(Request::create('/dev/components'));
    } finally {
        [$_SERVER['APP_ENV'], $_ENV['APP_ENV']] = $previous;
    }

    expect($response->getStatusCode())->toBe(404);
});

test('queue status labels exist in english and bangla', function (string $status) {
    foreach (['en', 'bn'] as $locale) {
        $label = trans('app.queue.status.'.$status, [], $locale);

        expect($label)->not->toBe('app.queue.status.'.$status)->and($label)->not->toBeEmpty();
    }

    expect(trans('app.queue.status.'.$status, [], 'bn'))->not->toBe(trans('app.queue.status.'.$status, [], 'en'));
})->with(['booked', 'waiting', 'with_doctor', 'done', 'no_show', 'cancelled']);

test('component sheet strings are not shipped to every page', function () {
    $this->get('/login')->assertInertia(fn ($page) => $page
        ->has('translations.brand')
        ->missing('translations.dev_components')
        ->missing('strings'));
});
