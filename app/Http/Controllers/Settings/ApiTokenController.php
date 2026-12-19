<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Osobní tokeny pro API a MCP. Každý je vázaný na jedno včelařství (právo tenant:ID)
 * a má stejná oprávnění, jaká má uživatel v tomto včelařství.
 */
class ApiTokenController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $tenants = $user->tenants()->orderBy('name')->get(['tenants.id', 'tenants.name']);

        return Inertia::render('settings/api-tokens', [
            'tenants' => $tenants,
            'tokens' => $user->tokens()->latest()->get()->map(fn (PersonalAccessToken $t) => [
                'id' => $t->id,
                'name' => $t->name,
                'tenant' => $tenants->firstWhere('id', $this->tenantId($t))?->name,
                'last_used_at' => $t->last_used_at?->toIso8601String(),
                'created_at' => $t->created_at?->toIso8601String(),
            ]),
            'newToken' => session('new_token'),
            'mcpUrl' => url('/mcp'),
            'apiUrl' => url('/api/v1'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'tenant_id' => ['required', 'integer'],
        ]);

        $tenant = $request->user()->tenants()->whereKey($data['tenant_id'])->first();
        abort_if($tenant === null, 403);

        $token = $request->user()->createToken($data['name'], ['tenant:'.$tenant->id]);

        return back()->with('new_token', $token->plainTextToken);
    }

    public function destroy(Request $request, int $token): RedirectResponse
    {
        $request->user()->tokens()->whereKey($token)->delete();

        return back();
    }

    private function tenantId(PersonalAccessToken $token): ?int
    {
        $ability = collect($token->abilities)->first(fn ($a) => str_starts_with((string) $a, 'tenant:'));

        return $ability ? (int) substr($ability, 7) : null;
    }
}
