<?php

namespace App\Providers;

use App\Models\User;
use App\Support\TenantManager;
use Carbon\CarbonImmutable;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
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
        $this->configureApiDocs();

        // Běží před ověřením klíče: limit na klíč zařízení i na IP (proti hádání klíčů).
        RateLimiter::for('ingest', fn (Request $request) => [
            Limit::perMinute(120)->by('key:'.sha1((string) $request->header('X-Api-Key'))),
            Limit::perMinute(600)->by('ip:'.$request->ip()),
        ]);

        // Super admin smí vše (v rámci libovolného včelařství).
        Gate::before(fn ($user) => $user->is_super_admin ? true : null);
    }

    /**
     * Dokumentace API (/docs/api, export do docs/openapi.json). Je veřejná a popisuje
     * jen endpointy pro zařízení, interní API do ní nepatří.
     */
    protected function configureApiDocs(): void
    {
        Gate::define('viewApiDocs', fn (?User $user = null): bool => true);

        Scramble::configure()
            ->routes(fn (Route $route): bool => Str::startsWith($route->uri(), 'api/v1/ingest/'))
            ->withDocumentTransformers(function (OpenApi $openApi): void {
                $openApi->secure(SecurityScheme::apiKey('header', 'X-Api-Key'));
            });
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
