<?php

use App\Domain\Notifications\MedikromNotification;
use App\Domain\Notifications\Notifications\OtpCode;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

it('keeps the code and phone digits out of the queued job payload', function () {
    config(['queue.default' => 'database']);

    Notification::route('sms', '+8801712345678')->notify(new OtpCode(code: '482915'));

    $payload = (string) DB::table('jobs')->sole()->payload;

    expect(new OtpCode(code: '1'))->toBeInstanceOf(ShouldBeEncrypted::class)
        ->and($payload)->not->toContain('482915')
        ->and($payload)->not->toContain('1712345678')
        ->and($payload)->not->toContain('+8801712345678');
});

it('prunes failed jobs after a week', function () {
    $event = collect(app(Illuminate\Console\Scheduling\Schedule::class)->events())
        ->first(fn ($event) => str_contains($event->command, 'queue:prune-failed'));

    expect($event)->not->toBeNull()
        ->and($event->command)->toContain('--hours=168')
        ->and($event->expression)->toBe('0 0 * * *');
});

it('limits one attempt below the queue retry window', function () {
    expect((new OtpCode(code: '1'))->timeout)->toBe(60)
        ->toBeLessThan((int) config('queue.connections.database.retry_after'));
});
