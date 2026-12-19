<?php

namespace App\Http\Middleware;

use App\Support\TenantManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantSelected
{
    public function __construct(private readonly TenantManager $tenants) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->tenants->get() === null) {
            $user = $request->user();

            // Super admin bez včelařství patří do správy platformy.
            if ($user?->is_super_admin && $user->tenants()->doesntExist()) {
                return redirect()->route('admin.tenants.index');
            }

            return redirect()->route('tenants.select');
        }

        return $next($request);
    }
}
