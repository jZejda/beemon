<?php

namespace App\Http\Controllers\Tenant;

use App\Actions\Records\RecordTreatment;
use App\Enums\TenantPermission;
use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Treatment;
use App\Support\ResolutionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TreatmentController extends Controller
{
    public function index(): Response
    {
        Gate::authorize(TenantPermission::TreatmentsView->value);

        $rows = Treatment::with(['location:id,name', 'hive:id,name'])
            ->orderByDesc('treated_on')->orderByDesc('id')->limit(200)->get();

        return Inertia::render('treatments/index', [
            'treatments' => $rows->map(fn (Treatment $t) => [
                'id' => $t->id,
                'treated_on' => $t->treated_on->toDateString(),
                'product' => $t->product,
                'batch' => $t->batch,
                'dose' => $t->dose,
                'supplier' => $t->supplier,
                'withdrawal_days' => $t->withdrawal_days,
                'location' => $t->location?->name,
                'hive' => $t->hive?->name,
                'note' => $t->note,
            ]),
            'locations' => Location::with('hives:id,location_id,name')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request, RecordTreatment $action): RedirectResponse
    {
        Gate::authorize(TenantPermission::TreatmentsManage->value);

        try {
            $action->handle($request->only(['location', 'hive', 'product', 'batch', 'dose', 'supplier', 'withdrawal_days', 'treated_on', 'note']), $request->user());
        } catch (ResolutionException $e) {
            return back()->withErrors(['location' => $e->getMessage()]);
        }

        return back();
    }

    public function destroy(Treatment $treatment): RedirectResponse
    {
        Gate::authorize(TenantPermission::TreatmentsManage->value);

        $treatment->delete();

        return back();
    }
}
