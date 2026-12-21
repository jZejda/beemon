<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\TenantPermission;
use App\Http\Controllers\Controller;
use App\Models\Gateway;
use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class LocationController extends Controller
{
    public function index(): Response
    {
        Gate::authorize(TenantPermission::LocationsView->value);

        return Inertia::render('locations/index', [
            'locations' => Location::withCount('hives')->with('gateways.latestEnvironment')->orderBy('name')->get()
                ->map(fn (Location $l) => [
                    ...$l->only(['id', 'name', 'note', 'latitude', 'longitude', 'hives_count']),
                    'environment' => $l->gateways
                        ->filter(fn (Gateway $g) => $g->latestEnvironment?->location_id === $l->id)
                        ->map(fn (Gateway $g) => [
                            'gateway' => $g->name,
                            'temperature_c' => $g->latestEnvironment?->temperature_c,
                            'humidity_pct' => $g->latestEnvironment?->humidity_pct,
                            'measured_at' => $g->latestEnvironment?->measured_at,
                        ])->values(),
                ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize(TenantPermission::LocationsManage->value);

        Location::create($this->validated($request));

        return back();
    }

    public function update(Request $request, Location $location): RedirectResponse
    {
        Gate::authorize(TenantPermission::LocationsManage->value);

        $location->update($this->validated($request));

        return back();
    }

    public function destroy(Location $location): RedirectResponse
    {
        Gate::authorize(TenantPermission::LocationsManage->value);

        if ($location->hives()->exists()) {
            return back()->withErrors(['location' => 'Stanoviště s úly nejde smazat, nejdřív úly přesuň nebo smaž.']);
        }

        if ($location->gateways()->exists()) {
            return back()->withErrors(['location' => 'Stanoviště s bránou nejde smazat, nejdřív bránu přesuň nebo smaž.']);
        }

        $location->delete();

        return back();
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:2000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);
    }
}
