<?php

namespace App\Providers;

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

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(TenantContext::class);
        $this->app->singleton(SmsGateway::class, fn () => SmsGateways::make());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        Notification::extend('sms', fn ($app) => $app->make(SmsChannel::class));
        Notification::extend('mail', fn ($app) => $app->make(LoggedMailChannel::class));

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

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
