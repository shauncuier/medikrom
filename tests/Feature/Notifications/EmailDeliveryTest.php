<?php

use App\Domain\Audit\AuditAction;
use App\Domain\Audit\AuditLog;
use App\Domain\Notifications\Logs\DeliveryStatus;
use App\Domain\Notifications\Logs\EmailLog;
use App\Domain\Notifications\Notifications\InvitationSent;
use App\Domain\Notifications\Notifications\OtpCode;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;

function breakMailer(): void
{
    Mail::extend('broken', fn () => new class extends AbstractTransport
    {
        protected function doSend(SentMessage $message): void
        {
            throw new TransportException('550 mailbox karim@example.com rejected');
        }

        public function __toString(): string
        {
            return 'broken';
        }
    });
    config(['mail.default' => 'broken', 'mail.mailers.broken' => ['transport' => 'broken']]);
}

it('sends an invitation email in the recipient language and logs it without the body or address', function () {
    $user = User::factory()->create(['email' => 'Karim@Example.com']);
    $user->forceFill(['locale' => 'bn'])->save();
    $subjects = [];
    Event::listen(MessageSent::class, function (MessageSent $event) use (&$subjects) {
        $subjects[] = $event->message->getSubject();
    });

    $user->notify(new InvitationSent('Demo Clinic', 'Dr. Rahman', 'https://medikrom.test/i/abc'));

    expect($subjects)->toBe(['মেডিক্রমে Demo Clinic-এ আপনার আমন্ত্রণ']);

    $log = EmailLog::query()->sole();
    $row = json_encode($log->getAttributes());

    expect($log->status)->toBe(DeliveryStatus::Sent)
        ->and($log->event)->toBe('invitation.sent')
        ->and($log->locale)->toBe('bn')
        ->and($log->recipient_domain)->toBe('example.com')
        ->and($log->recipient_hash)->toBe(hash_hmac('sha256', 'karim@example.com', (string) config('app.key')))
        ->and($log->provider_message_id)->not->toBeEmpty()
        ->and($row)->not->toContain('Karim')
        ->and($row)->not->toContain('Rahman')
        ->and($row)->not->toContain('abc');
});

it('queues email with three tries and the configured backoff', function () {
    Queue::fake();

    Notification::route('mail', 'guest@example.com')->notify(new OtpCode(code: '123456'));

    Queue::assertPushed(
        SendQueuedNotifications::class,
        fn ($job) => $job->channels === ['mail'] && $job->tries === 3 && $job->backoff() === [30, 120, 600],
    );
});

it('logs a failed attempt with an error code and no provider message', function () {
    breakMailer();

    expect(fn () => Notification::route('mail', 'karim@example.com')->notify(new OtpCode(code: '445566', locale: 'en')))
        ->toThrow(TransportException::class);

    $log = EmailLog::query()->sole();

    expect($log->status)->toBe(DeliveryStatus::Queued)
        ->and($log->attempts)->toBe(1)
        ->and($log->error_code)->toBe('TransportException')
        ->and(json_encode($log->getAttributes()))->not->toContain('karim')
        ->and(json_encode($log->getAttributes()))->not->toContain('445566');
});

it('marks the email failed after the last try', function () {
    breakMailer();
    $send = fn () => Notification::route('mail', 'karim@example.com')->notify(tap(new OtpCode(code: '445566', locale: 'en'), fn ($n) => $n->id = '01938a3e-0000-7000-8000-000000000001'));

    foreach (range(1, 3) as $attempt) {
        expect($send)->toThrow(TransportException::class);
    }

    expect(EmailLog::query()->sole()->status)->toBe(DeliveryStatus::Failed);
});

it('logs Laravel account mails too', function () {
    $user = User::factory()->unverified()->create();

    $user->notify(new VerifyEmail);

    expect(EmailLog::query()->sole()->event)->toBe('laravel.verify_email');
});

it('records an otp audit row for an emailed code', function () {
    Notification::route('mail', 'guest@example.com')->notify(new OtpCode(code: '778899', locale: 'en'));

    $audit = AuditLog::query()->where('action', AuditAction::NotificationOtpSent)->sole();

    expect($audit->metadata['channel'])->toBe('mail')
        ->and(json_encode($audit->metadata))->not->toContain('778899');
});
