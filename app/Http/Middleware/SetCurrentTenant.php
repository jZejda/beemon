<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Support\TenantManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Určí aktuální včelařství uživatele (ze session, nebo automaticky když má jediné)
 * a nastaví ho pro oprávnění i pro modely s BelongsToTenant.
 */
class SetCurrentTenant
{
    public function __construct(private readonly TenantManager $tenants) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $tenant = null;

        if ($user) {
            $tenantId = (int) $request->session()->get('tenant_id');

            if ($tenantId) {
                $tenant = $user->is_super_admin
                    ? Tenant::find($tenantId)
                    : $user->tenants()->whereKey($tenantId)->first();
            }

            if (! $tenant) {
                $request->session()->forget('tenant_id');
                $memberships = $user->tenants()->limit(2)->get();

                if ($memberships->count() === 1) {
                    $tenant = $memberships->first();
                    $request->session()->put('tenant_id', $tenant->id);
                }
            }
        }

        $this->tenants->set($tenant);

        return $next($request);
    }
}
