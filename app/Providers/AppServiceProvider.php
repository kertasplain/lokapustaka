<?php

namespace App\Providers;

use App\Models\User;
use App\Services\SecurityNotificationService;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->isProduction() && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Event::listen(Login::class, function (Login $event): void {
            if (! $event->user instanceof User) {
                return;
            }

            if ($this->app->runningInConsole() && ! $this->app->runningUnitTests()) {
                return;
            }

            app(SecurityNotificationService::class)->notifyUserLogin($event->user, request());
        });

        Event::listen(Lockout::class, function (Lockout $event): void {
            app(SecurityNotificationService::class)->notifyBotLoginAttempt(
                $event->request,
                'Terlalu banyak percobaan login gagal beruntun (Rate Limit Lockout)',
                (string) $event->request->input('email', ''),
            );
        });
    }
}
