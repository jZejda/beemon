<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Support\TenantManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pro API a MCP: včelařství je zapsané v právech tokenu (tenant:ID).
 * Token tak funguje jen v jednom včelařství a jen pokud je uživatel stále jeho členem.
 */
class SetTenantFromToken
{
    public function __construct(private readonly TenantManager $tenants) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $abilities = $user?->currentAccessToken()?->abilities ?? [];

        $tenantId = collect($abilities)
            ->first(fn ($a) => is_string($a) && str_starts_with($a, 'tenant:'));
        $tenantId = $tenantId ? (int) substr($tenantId, 7) : null;

        $tenant = $tenantId
            ? ($user->is_super_admin ? Tenant::find($tenantId) : $user->tenants()->whereKey($tenantId)->first())
            : null;

        if (! $tenant) {
            return response()->json(['message' => 'Token nepatří k žádnému včelařství, ve kterém jsi členem.'], 403);
        }

        $this->tenants->set($tenant);

        return $next($request);
    }
}
