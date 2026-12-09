<?php

use App\Domain\Auth\Otp\OtpCode;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('queue:prune-failed --hours=168')->daily();

Schedule::command('notifications:fail-stale')->everyFiveMinutes();

// Expired OTP rows (hashes only) are kept a day to spot abuse, then removed.
Schedule::command('model:prune', ['--model' => [OtpCode::class]])->daily();
