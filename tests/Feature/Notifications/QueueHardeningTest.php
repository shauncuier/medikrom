<?php

use App\Domain\Audit\AuditLog;
use App\Domain\Notifications\Logs\DeliveryStatus;
use App\Domain\Notifications\Logs\EmailLog;
use App\Domain\Notifications\Logs\SmsLog;
use App\Domain\Notifications\MedikromNotification;
use App\Domain\Notifications\Notifications\InvitationSent;
use App\Domain\Notifications\Notifications\OtpCode;
use App\Domain\Notifications\Sms\FakeSmsGateway;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Illuminate\Support\Str;

it('keeps the code and phone digits out of the queued job payload', function () {
    config(['queue.default' => 'database']);

    NotificationFacade::route('sms', '+8801712345678')->notify(new OtpCode(code: '482915'));

    $payload = (string) DB::table('jobs')->sole()->payload;

    expect(new OtpCode(code: '1'))->toBeInstanceOf(ShouldBeEncrypted::class)
        ->and($payload)->not->toContain('482915')
        ->and($payload)->not->toContain('1712345678')
        ->and($payload)->not->toContain('+8801712345678');
});

it('prunes failed jobs after a week', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event) => str_contains($event->command, 'queue:prune-failed'));

    expect($event)->not->toBeNull()
        ->and($event->command)->toContain('--hours=168')
        ->and($event->expression)->toBe('0 0 * * *');
});

it('limits one attempt below the queue retry window', function () {
    expect((new OtpCode(code: '1'))->timeout)->toBe(60)
        ->toBeLessThan((int) config('queue.connections.database.retry_after'));
});

function queuedJob(MedikromNotification $notification, string $channel, string $route): SendQueuedNotifications
{
    $notification->id = (string) Str::uuid();
    $notifiable = (new AnonymousNotifiable)->route($channel, $route);
    $notification->via($notifiable);

    return new SendQueuedNotifications($notifiable, $notification, [$channel]);
}

it('does not resend an SMS whose log row is already sent', function () {
    $fake = FakeSmsGateway::install();
    $job = queuedJob(new OtpCode(code: '135790'), 'sms', '+8801712345678');

    $job->handle(app(ChannelManager::class));
    $job->handle(app(ChannelManager::class));

    expect($fake->sent())->toHaveCount(1)
        ->and(SmsLog::query()->sole()->attempts)->toBe(1);
});

it('does not resend an email whose log row is already sent', function () {
    $sent = 0;
    Event::listen(MessageSent::class, function () use (&$sent) {
        $sent++;
    });
    $job = queuedJob(new InvitationSent('Demo Clinic', 'Dr. Rahman', 'https://medikrom.test/i/abc'), 'mail', 'guest@example.com');

    $job->handle(app(ChannelManager::class));
    $job->handle(app(ChannelManager::class));

    expect($sent)->toBe(1)
        ->and(EmailLog::query()->sole()->status)->toBe(DeliveryStatus::Sent);
});

it('reports a bookkeeping failure after the send instead of rethrowing into a resend', function () {
    Exceptions::fake();
    $fake = FakeSmsGateway::install();
    AuditLog::creating(fn () => throw new RuntimeException('audit down'));
    $job = queuedJob(new OtpCode(code: '135790'), 'sms', '+8801712345678');

    $job->handle(app(ChannelManager::class));
    $job->handle(app(ChannelManager::class));

    Exceptions::assertReported(fn (RuntimeException $e) => $e->getMessage() === 'audit down');
    expect($fake->sent())->toHaveCount(1)
        ->and(SmsLog::query()->sole()->status)->toBe(DeliveryStatus::Sent);
});

it('marks a failure final at once when the notification is not queued', function () {
    $plain = new class extends Notification {};
    $log = EmailLog::open('n-1', 'laravel.plain', 'a@example.com', 'en', null);

    $log->recordFailure('TransportException', $plain);

    expect($log->fresh()->status)->toBe(DeliveryStatus::Failed)
        ->and($log->fresh()->attempts)->toBe(1);
});

it('fails queued rows older than twenty minutes as stale and leaves fresh ones', function () {
    $old = SmsLog::open('n-old', 'otp.code', '+8801712345678', 'en', 1, 'log', null);
    $fresh = SmsLog::open('n-fresh', 'otp.code', '+8801812345678', 'en', 1, 'log', null);
    $oldMail = EmailLog::open('n-old', 'otp.code', 'a@example.com', 'en', null);
    SmsLog::query()->whereKey($old->id)->update(['updated_at' => now()->subMinutes(21)]);
    EmailLog::query()->whereKey($oldMail->id)->update(['updated_at' => now()->subMinutes(21)]);

    $this->artisan('notifications:fail-stale')->assertSuccessful();

    expect($old->fresh()->status)->toBe(DeliveryStatus::Failed)
        ->and($old->fresh()->error_code)->toBe('stale')
        ->and($oldMail->fresh()->status)->toBe(DeliveryStatus::Failed)
        ->and($fresh->fresh()->status)->toBe(DeliveryStatus::Queued);
});

it('retries an OTP quickly and stops once the code has expired', function () {
    $otp = new OtpCode(code: '123456', minutes: 5);

    expect($otp->backoff())->toBe([5, 15, 30])
        ->and($otp->retryUntil()->getTimestamp())->toBeGreaterThan(now()->addMinutes(4)->getTimestamp())
        ->toBeLessThanOrEqual(now()->addMinutes(5)->getTimestamp());
});
