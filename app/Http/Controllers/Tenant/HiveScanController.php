<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Hive;
use App\Models\Scopes\TenantScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Cíl QR kódu na úlu (/h/{token}). Po přihlášení přepne na včelařství úlu a otevře jeho detail.
 * Cizímu uživateli (a neexistujícímu tokenu) vrací 404, ať se existence úlu neprozradí.
 */
class HiveScanController extends Controller
{
    public function __invoke(Request $request, string $token): RedirectResponse
    {
        $hive = Hive::withoutGlobalScope(TenantScope::class)->where('qr_token', $token)->first();
        $user = $request->user();

        $isMember = $hive && ($user->is_super_admin || $user->tenants()->whereKey($hive->tenant_id)->exists());
        abort_unless($isMember, 404);

        $request->session()->put('tenant_id', $hive->tenant_id);

        return to_route('hives.show', $hive->id);
    }
}
