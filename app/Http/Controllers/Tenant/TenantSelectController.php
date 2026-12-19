<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TenantSelectController extends Controller
{
    public function show(Request $request): Response
    {
        return Inertia::render('tenants/select', [
            'tenants' => $request->user()->tenants()->orderBy('name')->get(['tenants.id', 'tenants.name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['tenant_id' => ['required', 'integer']]);

        $tenant = $request->user()->tenants()->whereKey($data['tenant_id'])->first();
        abort_unless($tenant instanceof Tenant, 403);

        $request->session()->put('tenant_id', $tenant->id);

        return to_route('dashboard');
    }
}
