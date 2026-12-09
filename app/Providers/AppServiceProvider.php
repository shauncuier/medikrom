<?php

namespace App\Providers;

use App\Domain\Auth\Sessions\SessionDriverCheck;
use App\Domain\Files\FileScanner;
use App\Domain\Files\Scanners\ClamAvScanner;
use App\Domain\Files\Scanners\FakeScanner;
use App\Domain\Files\Scanners\NoneScanner;
use App\Domain\Notifications\Channels\LoggedMailChannel;
use App\Domain\Notifications\Channels\SmsChannel;
use App\Domain\Notifications\Sms\SmsGateway;
use App\Domain\Notifications\Sms\SmsGateways;
use App\Domain\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(TenantContext::class);
        $this->app->singleton(SmsGateway::class, fn () => SmsGateways::make());
        $this->app->bind(FileScanner::class, fn (): FileScanner => $this->fileScanner());
    }

    private function fileScanner(): FileScanner
    {
        $socket = config('files.clamav.socket');

        return match (config('files.scanner')) {
            'clamav' => new ClamAvScanner(
                is_string($socket) && $socket !== ''
                    ? "unix://{$socket}"
                    : 'tcp://'.config('files.clamav.host').':'.config('files.clamav.port'),
                (float) config('files.clamav.timeout'),
            ),
            'fake' => new FakeScanner,
            'none' => new NoneScanner,
            default => throw new InvalidArgumentException('Unknown files.scanner driver.'),
        };
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        Notification::extend('sms', fn ($app) => $app->make(SmsChannel::class));
        Notification::extend('mail', fn ($app) => $app->make(LoggedMailChannel::class));

        if (! app()->runningInConsole()) {
            SessionDriverCheck::warnIfUntracked();
        }

        // The e2e server must serve built assets even while a dev server's public/hot exists.
        if (app()->environment('e2e')) {
            Vite::useHotFile(storage_path('framework/vite.hot'));
        }
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        // SPEC-identity: 8-128 characters with a letter and a number; the breach check needs the
        // internet, so it runs in production only.
        Password::defaults(function (): Password {
            $rule = Password::min(8)->max(128)->letters()->numbers();

            return app()->isProduction() ? $rule->uncompromised() : $rule;
        });
    }
}
