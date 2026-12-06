<?php

use App\Support\Time;
use Carbon\CarbonImmutable;
use Tests\TestCase;

uses(TestCase::class);

it('shows utc in dhaka time', function () {
    $utc = CarbonImmutable::parse('2026-12-07 18:30:00', 'UTC');
    expect(Time::local($utc)->format('Y-m-d H:i'))->toBe('2026-12-08 00:30')
        ->and(Time::format($utc, 'H:i', 'bn'))->toBe('০০:৩০');
});

it('keeps the app timezone utc', fn () => expect(config('app.timezone'))->toBe('UTC'));
