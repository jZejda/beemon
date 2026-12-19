<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Tenants\CreateTenant;
use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TenantController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/tenants/index', [
            'tenants' => Tenant::withCount('users')->orderBy('name')->get()
                ->map(fn (Tenant $t) => [
                    'id' => $t->id,
                    'name' => $t->name,
                    'slug' => $t->slug,
                    'users_count' => $t->users_count,
                    'created_at' => $t->created_at?->toDateString(),
                ]),
        ]);
    }

    public function store(Request $request, CreateTenant $createTenant): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'owner_email' => ['required', 'email:rfc', 'max:255'],
            'owner_name' => ['nullable', 'string', 'max:255'],
        ]);

        $createTenant->handle($data['name'], $data['owner_email'], $data['owner_name'] ?? null);

        return to_route('admin.tenants.index');
    }

    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        $tenant->update($request->validate(['name' => ['required', 'string', 'max:255']]));

        return to_route('admin.tenants.index');
    }

    /** Super admin vstoupí do včelařství (např. kvůli podpoře). */
    public function enter(Request $request, Tenant $tenant): RedirectResponse
    {
        $request->session()->put('tenant_id', $tenant->id);

        return to_route('dashboard');
    }
}
