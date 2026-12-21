<?php

namespace App\Http\Middleware;

use App\Models\Device;
use App\Models\Gateway;
use App\Models\Scopes\TenantScope;
use App\Support\TenantManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ověří bránu podle hlavičky X-Api-Key a nastaví včelařství, do kterého patří.
 */
class AuthenticateGateway
{
    public function __construct(private readonly TenantManager $tenants) {}

    public function handle(Request $request, Closure $next): Response
    {
        $key = (string) $request->header('X-Api-Key', '');

        $gateway = $key === '' ? null : Gateway::withoutGlobalScope(TenantScope::class)
            ->with('tenant')
            ->where('api_key_hash', Device::hashKey($key))
            ->where('active', true)
            ->first();

        if (! $gateway) {
            return response()->json(['message' => 'Neplatný API klíč.'], 401);
        }

        $this->tenants->set($gateway->tenant);
        $request->attributes->set('gateway', $gateway);

        return $next($request);
    }
}
