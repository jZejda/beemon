<?php

namespace App\Http\Middleware;

use App\Enums\TenantPermission;
use App\Support\TenantManager;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
                'is_super_admin' => (bool) $request->user()?->is_super_admin,
                'can' => $this->permissions($request),
            ],
            'tenant' => fn () => app(TenantManager::class)->get()?->only(['id', 'name', 'slug']),
            'tenantCount' => fn () => $request->user()?->tenants()->count() ?? 0,
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * Oprávnění uživatele v aktuálním včelařství, pro skrývání prvků v UI.
     * Skutečná kontrola vždy probíhá na serveru.
     *
     * @return array<int, string>
     */
    private function permissions(Request $request): array
    {
        $user = $request->user();

        if (! $user || app(TenantManager::class)->get() === null) {
            return [];
        }

        if ($user->is_super_admin) {
            return TenantPermission::values();
        }

        return $user->getAllPermissions()->map(fn ($permission): string => (string) $permission->name)->values()->all();
    }
}
