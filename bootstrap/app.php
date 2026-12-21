<?php

use App\Http\Middleware\AuthenticateDevice;
use App\Http\Middleware\AuthenticateGateway;
use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\EnsureTenantSelected;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\LogRejectedIngest;
use App\Http\Middleware\SetCurrentTenant;
use App\Http\Middleware\SetTenantFromToken;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->alias([
            'device' => AuthenticateDevice::class,
            'gateway' => AuthenticateGateway::class,
            'log.ingest' => LogRejectedIngest::class,
            'super_admin' => EnsureSuperAdmin::class,
            'token.tenant' => SetTenantFromToken::class,
            'tenant' => EnsureTenantSelected::class,
        ]);

        // Tenant musí být znám před route model bindingem.
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: SetCurrentTenant::class);

        $middleware->web(append: [
            SetCurrentTenant::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
