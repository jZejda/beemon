<?php

namespace App\Http\Controllers\Tenant;

use App\Actions\Records\RecordHarvest;
use App\Enums\TenantPermission;
use App\Http\Controllers\Controller;
use App\Models\Harvest;
use App\Models\Location;
use App\Support\ResolutionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class HarvestController extends Controller
{
    public function index(): Response
    {
        Gate::authorize(TenantPermission::HarvestsView->value);

        $rows = Harvest::with(['location:id,name', 'hive:id,name'])
            ->orderByDesc('harvested_on')->orderByDesc('id')->limit(200)->get();

        return Inertia::render('harvests/index', [
            'harvests' => $rows->map(fn (Harvest $h) => [
                'id' => $h->id,
                'harvested_on' => $h->harvested_on->toDateString(),
                'amount_kg' => (float) $h->amount_kg,
                'location' => $h->location?->name,
                'hive' => $h->hive?->name,
                'honey_type' => $h->honey_type,
                'note' => $h->note,
            ]),
            'total_this_year_kg' => (float) Harvest::whereYear('harvested_on', now()->year)->sum('amount_kg'),
            'locations' => Location::with('hives:id,location_id,name')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request, RecordHarvest $action): RedirectResponse
    {
        Gate::authorize(TenantPermission::HarvestsManage->value);

        try {
            $action->handle($request->only(['location', 'hive', 'amount_kg', 'harvested_on', 'honey_type', 'note']), $request->user());
        } catch (ResolutionException $e) {
            return back()->withErrors(['location' => $e->getMessage()]);
        }

        return back();
    }

    public function destroy(Harvest $harvest): RedirectResponse
    {
        Gate::authorize(TenantPermission::HarvestsManage->value);

        $harvest->delete();

        return back();
    }
}
