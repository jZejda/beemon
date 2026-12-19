<?php

namespace App\Http\Middleware;

use App\Models\Device;
use App\Models\Scopes\TenantScope;
use App\Support\TenantManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ověří zařízení podle hlavičky X-Api-Key a nastaví včelařství, do kterého patří.
 */
class AuthenticateDevice
{
    public function __construct(private readonly TenantManager $tenants) {}

    public function handle(Request $request, Closure $next): Response
    {
        $key = (string) $request->header('X-Api-Key', '');

        $device = $key === '' ? null : Device::withoutGlobalScope(TenantScope::class)
            ->with('tenant')
            ->where('api_key_hash', Device::hashKey($key))
            ->where('active', true)
            ->first();

        if (! $device) {
            return response()->json(['message' => 'Neplatný API klíč.'], 401);
        }

        $this->tenants->set($device->tenant);
        $request->attributes->set('device', $device);

        return $next($request);
    }
}
