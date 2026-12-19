<?php

namespace App\Providers;

use App\Support\TenantManager;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(TenantManager::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        // Běží před ověřením klíče: limit na klíč zařízení i na IP (proti hádání klíčů).
        RateLimiter::for('ingest', fn (Request $request) => [
            Limit::perMinute(120)->by('key:'.sha1((string) $request->header('X-Api-Key'))),
            Limit::perMinute(600)->by('ip:'.$request->ip()),
        ]);

        // Super admin smí vše (v rámci libovolného včelařství).
        Gate::before(fn ($user) => $user->is_super_admin ? true : null);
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
