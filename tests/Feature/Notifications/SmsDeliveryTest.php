<?php

use App\Domain\Audit\AuditAction;
use App\Domain\Audit\AuditLog;
use App\Domain\Notifications\Logs\DeliveryStatus;
use App\Domain\Notifications\Logs\SmsLog;
use App\Domain\Notifications\MedikromNotification;
use App\Domain\Notifications\Notifications\InvitationSent;
use App\Domain\Notifications\Notifications\OtpCode;
use App\Domain\Notifications\Sms\FakeSmsGateway;
use App\Domain\Notifications\Sms\InvalidSmsRecipient;
use App\Domain\Notifications\Sms\SmsSendFailed;
use App\Domain\Organizations\Models\Organization;
use App\Domain\Tenancy\Workspace;
use App\Domain\Tenancy\WorkspaceType;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

const PATIENT_PHONE = '+8801712345678';

function smsLogs(): array
{
    return SmsLog::query()->get()->all();
}

it('queues an OTP SMS with three tries and the configured backoff', function () {
    Queue::fake();

    Notification::route('sms', PATIENT_PHONE)->notify(new OtpCode(code: '123456'));

    Queue::assertPushed(SendQueuedNotifications::class, function (SendQueuedNotifications $job) {
        return $job->channels === ['sms']
            && $job->tries === 3
            && $job->backoff() === [30, 120, 600]
            && $job->notification instanceof OtpCode;
    });
});

it('sends through the gateway and logs a sent row with hashed phone and last four digits', function () {
    $fake = FakeSmsGateway::install();

    Notification::route('sms', PATIENT_PHONE)->notify(new OtpCode(code: '123456'));

    expect($fake->sent())->toHaveCount(1)
        ->and($fake->sent()[0]->to)->toBe(PATIENT_PHONE)
        ->and($fake->sent()[0]->body)->toContain('123456');

    $log = SmsLog::query()->sole();

    expect($log->status)->toBe(DeliveryStatus::Sent)
        ->and($log->event)->toBe('otp.code')
        ->and($log->recipient_last4)->toBe('5678')
        ->and($log->recipient_hash)->toBe(hash_hmac('sha256', PATIENT_PHONE, (string) config('app.key')))
        ->and($log->provider)->toBe('fake')
        ->and($log->provider_message_id)->toStartWith('fake-')
        ->and($log->segments)->toBe(1)
        ->and($log->attempts)->toBe(1);
});

it('sends guests a Bangla SMS by default and the caller language when given', function () {
    $fake = FakeSmsGateway::install();

    Notification::route('sms', PATIENT_PHONE)->notify(new OtpCode(code: '123456'));
    Notification::route('sms', PATIENT_PHONE)->notify(new OtpCode(code: '654321', locale: 'en'));

    [$bangla, $english] = $fake->sent();

    expect($bangla->locale)->toBe('bn')
        ->and($bangla->body)->toContain('মেডিক্রম কোড 123456')
        ->and(mb_strlen($bangla->body))->toBeLessThanOrEqual(70)
        ->and($english->locale)->toBe('en')
        ->and($english->body)->toStartWith('Your Medikrom code is 654321')
        ->and(strlen($english->body))->toBeLessThanOrEqual(160);
});

it('stores no body, OTP or raw phone in sms_logs and application logs', function () {
    FakeSmsGateway::install();
    $lines = [];
    Log::listen(function ($event) use (&$lines) {
        $lines[] = $event->message.json_encode($event->context);
    });

    Notification::route('sms', '01712345678')->notify(new OtpCode(code: '987654'));

    $row = json_encode(SmsLog::query()->sole()->getAttributes());
    $audit = json_encode(AuditLog::query()->get()->toArray());

    foreach ([$row, $audit, ...$lines] as $text) {
        expect($text)->not->toContain('987654')
            ->and($text)->not->toContain('1712345678')
            ->and($text)->not->toContain('মেডিক্রম');
    }
});

it('masks the number in the log driver line', function () {
    $lines = [];
    Log::listen(function ($event) use (&$lines) {
        $lines[] = $event->message.json_encode($event->context);
    });

    Notification::route('sms', PATIENT_PHONE)->notify(new OtpCode(code: '246810'));

    expect($lines)->toHaveCount(1)
        ->and($lines[0])->toContain('sms.log_driver')
        ->and($lines[0])->toContain('+880*******5678')
        ->and($lines[0])->not->toContain('246810')
        ->and(SmsLog::query()->sole()->provider)->toBe('log');
});

it('refuses a recipient that is not a Bangladeshi mobile number before queueing', function () {
    Queue::fake();

    expect(fn () => Notification::route('sms', '+447700900123')->notify(new OtpCode(code: '123456')))
        ->toThrow(InvalidSmsRecipient::class);

    Queue::assertNothingPushed();
});

it('keeps the row queued between retries and marks it failed with the provider code after the last try', function () {
    $fake = FakeSmsGateway::install()->failNext('GW_TIMEOUT', times: 3);
    $notification = new OtpCode(code: '135790');
    $notification->id = (string) Str::uuid();
    $notifiable = (new AnonymousNotifiable)->route('sms', PATIENT_PHONE);
    $notification->via($notifiable);
    $job = new SendQueuedNotifications($notifiable, $notification, ['sms']);

    foreach ([1 => DeliveryStatus::Queued, 2 => DeliveryStatus::Queued, 3 => DeliveryStatus::Failed] as $attempt => $status) {
        expect(fn () => $job->handle(app(ChannelManager::class)))->toThrow(SmsSendFailed::class);

        $log = SmsLog::query()->sole();
        expect($log->attempts)->toBe($attempt)
            ->and($log->status)->toBe($status)
            ->and($log->error_code)->toBe('GW_TIMEOUT');
    }

    expect($fake->sent())->toBeEmpty()
        ->and(json_encode(SmsLog::query()->sole()->getAttributes()))->not->toContain('135790');
});

it('recovers on a retry and records sent', function () {
    FakeSmsGateway::install()->failNext('GW_TIMEOUT');
    $notification = new OtpCode(code: '135790');
    $notification->id = (string) Str::uuid();
    $notifiable = (new AnonymousNotifiable)->route('sms', PATIENT_PHONE);
    $notification->via($notifiable);
    $job = new SendQueuedNotifications($notifiable, $notification, ['sms']);

    expect(fn () => $job->handle(app(ChannelManager::class)))->toThrow(SmsSendFailed::class);
    $job->handle(app(ChannelManager::class));

    $log = SmsLog::query()->sole();
    expect($log->status)->toBe(DeliveryStatus::Sent)
        ->and($log->attempts)->toBe(2)
        ->and($log->error_code)->toBeNull();
});

it('records notification.otp_sent without the code', function () {
    FakeSmsGateway::install();

    Notification::route('sms', PATIENT_PHONE)->notify(new OtpCode(code: '112233'));

    $audit = AuditLog::query()->where('action', AuditAction::NotificationOtpSent)->sole();
    $log = SmsLog::query()->sole();

    expect($audit->metadata)->toMatchArray(['event' => 'otp.code', 'channel' => 'sms', 'log_id' => $log->id])
        ->and(json_encode($audit->metadata))->not->toContain('112233');
});

it('records notification.invitation_sent with the workspace it was sent from', function () {
    FakeSmsGateway::install();
    $organization = Organization::factory()->create();
    enterWorkspace(new Workspace(WorkspaceType::Organization, $organization->id));

    Notification::route('sms', PATIENT_PHONE)->notify(new InvitationSent('Demo Clinic', 'Dr. Rahman', 'https://medikrom.test/i/abc'));

    $audit = AuditLog::query()->where('action', AuditAction::NotificationInvitationSent)->sole();
    $log = SmsLog::query()->sole();

    expect($audit->organization_id)->toBe($organization->id)
        ->and($audit->metadata)->toMatchArray(['event' => 'invitation.sent', 'channel' => 'sms'])
        ->and($log->organization_id)->toBe($organization->id);
});

it('keeps the inviter name out of the invitation SMS', function () {
    $fake = FakeSmsGateway::install();

    Notification::route('sms', PATIENT_PHONE)->notify(new InvitationSent('Demo Clinic', 'Dr. Rahman', 'https://medikrom.test/i/abc'));

    expect($fake->sent()[0]->body)->toContain('Demo Clinic')
        ->and($fake->sent()[0]->body)->toContain('https://medikrom.test/i/abc')
        ->and($fake->sent()[0]->body)->not->toContain('Rahman');
});

it('only lets Medikrom notifications use the sms channel', function () {
    $plain = new class extends Illuminate\Notifications\Notification
    {
        public function via(object $notifiable): array
        {
            return ['sms'];
        }
    };

    Notification::route('sms', PATIENT_PHONE)->notify($plain);
})->throws(LogicException::class);

it('declares every template variable and keeps SMS templates to SMS-safe ones', function (MedikromNotification $notification) {
    foreach (['en', 'bn'] as $locale) {
        $templates = Arr::dot(trans('notifications.events.'.$notification->event(), [], $locale));

        foreach ($templates as $key => $template) {
            preg_match_all('/:([a-z_]+)/', $template, $matches);
            $allowed = $key === 'sms' ? $notification->smsVariables() : array_keys($notification->variables());

            expect(array_diff($matches[1], $allowed))->toBe([], "{$locale} {$notification->event()}.{$key}");
        }
    }
})->with([
    'otp' => fn () => new OtpCode(code: '123456'),
    'invitation' => fn () => new InvitationSent('Demo Clinic', 'Dr. Rahman', 'https://medikrom.test/i/abc'),
]);
