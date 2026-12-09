<?php

use App\Domain\Notifications\MedikromNotification;
use App\Domain\Notifications\Notifications\OtpCode;
use App\Domain\Notifications\SmsContentGuard;
use App\Domain\Notifications\SmsContentViolation;

final class GuardProbeNotification extends MedikromNotification
{
    /**
     * @param  array<string, string|int>  $values
     * @param  list<string>  $safe
     */
    public function __construct(
        private array $values,
        private array $safe,
        private int $segments = 1,
        private ?string $link = null,
    ) {}

    public function event(): string
    {
        return 'probe.guard';
    }

    public function variables(): array
    {
        return $this->values;
    }

    public function smsVariables(): array
    {
        return $this->safe;
    }

    public function maxSmsSegments(): int
    {
        return $this->segments;
    }

    public function smsLink(): ?string
    {
        return $this->link;
    }

    protected function channels(object $notifiable): array
    {
        return ['sms'];
    }
}

function smsTemplate(string $locale, string $template): void
{
    $translator = app('translator');
    $translator->load('*', 'notifications', $locale);
    $translator->addLines(['notifications.events.probe.guard.sms' => $template], $locale);
}

it('renders the template with the SMS-safe variables', function () {
    smsTemplate('en', 'Serial :serial at :time.');

    $sms = SmsContentGuard::render(new GuardProbeNotification(['serial' => 18, 'time' => '7:30 PM'], ['serial', 'time']), 'en');

    expect($sms->body)->toBe('Serial 18 at 7:30 PM.')
        ->and($sms->segments)->toBe(1);
});

it('rejects a template that uses a variable not declared SMS-safe', function () {
    smsTemplate('en', 'Dr. :doctor: your code is :code.');

    SmsContentGuard::render(new GuardProbeNotification(['code' => '123456', 'doctor' => 'Rahman'], ['code']), 'en');
})->throws(SmsContentViolation::class, '[doctor]');

it('rejects a template that uses an undeclared variable', function () {
    smsTemplate('en', 'Your diagnosis: :diagnosis');

    SmsContentGuard::render(new GuardProbeNotification([], ['diagnosis']), 'en');
})->throws(SmsContentViolation::class, '[diagnosis]');

it('rejects an event with no SMS template', function () {
    SmsContentGuard::render(new GuardProbeNotification([], []), 'en');
})->throws(SmsContentViolation::class, 'no SMS template');

it('counts Bangla as 70 characters per segment and English as 160', function (string $locale, int $length, bool $fits) {
    smsTemplate($locale, str_repeat($locale === 'bn' ? 'ক' : 'a', $length));

    $render = fn () => SmsContentGuard::render(new GuardProbeNotification([], []), $locale);

    $fits ? expect($render()->segments)->toBe(1) : expect($render)->toThrow(SmsContentViolation::class, 'segment');
})->with([
    'bangla at the limit' => ['bn', 70, true],
    'bangla over' => ['bn', 71, false],
    'english at the limit' => ['en', 160, true],
    'english over' => ['en', 161, false],
]);

it('lets an event declare two segments', function () {
    smsTemplate('bn', str_repeat('ক', 134));

    expect(SmsContentGuard::render(new GuardProbeNotification([], [], segments: 2), 'bn')->segments)->toBe(2);

    smsTemplate('bn', str_repeat('ক', 135));

    SmsContentGuard::render(new GuardProbeNotification([], [], segments: 2), 'bn');
})->throws(SmsContentViolation::class);

it('truncates in production without cutting a variable and appends the link', function () {
    app()->detectEnvironment(fn () => 'production');
    smsTemplate('en', 'Hello :name, '.str_repeat('x', 150).' end');

    $sms = SmsContentGuard::render(new GuardProbeNotification(['name' => 'Karim'], ['name'], link: 'https://m.test/s/1'), 'en');

    expect(mb_strlen($sms->body))->toBeLessThanOrEqual(160)
        ->and($sms->body)->toStartWith('Hello Karim, xxx')
        ->and($sms->body)->toEndWith(' https://m.test/s/1')
        ->and($sms->segments)->toBe(1);
});

it('throws in production rather than drop a required variable like the code', function () {
    app()->detectEnvironment(fn () => 'production');
    smsTemplate('en', str_repeat('x', 150).' :code');

    SmsContentGuard::render(new GuardProbeNotification(['code' => 'ABCDEFGHIJKLMNOP'], ['code']), 'en');
})->throws(SmsContentViolation::class);

it('still drops the event link in production because it is appended after the cut', function () {
    app()->detectEnvironment(fn () => 'production');
    smsTemplate('en', str_repeat('x', 150).' :link');

    $sms = SmsContentGuard::render(new GuardProbeNotification(['link' => 'https://m.test/s/1'], ['link'], link: 'https://m.test/s/1'), 'en');

    expect($sms->body)->toEndWith(' https://m.test/s/1')
        ->and($sms->segments)->toBe(1);
});

it('sees placeholders with capitals and digits and refuses unknown ones', function () {
    smsTemplate('en', 'Code :Code2 now');

    SmsContentGuard::render(new GuardProbeNotification(['code' => '123'], ['code']), 'en');
})->throws(SmsContentViolation::class);

it('keeps real OTP messages inside one segment in both languages', function (string $locale) {
    $sms = SmsContentGuard::render(new OtpCode(code: '123456', minutes: 10), $locale);

    expect($sms->segments)->toBe(1)
        ->and(mb_strlen($sms->body))->toBeLessThanOrEqual($locale === 'bn' ? 70 : 160);
})->with(['en', 'bn']);
