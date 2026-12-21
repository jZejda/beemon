<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Records\RecordHarvest;
use App\Actions\Records\RecordIntervention;
use App\Actions\Records\RecordTreatment;
use App\Enums\TenantPermission;
use App\Http\Controllers\Controller;
use App\Models\Harvest;
use App\Models\Hive;
use App\Models\Location;
use App\Models\Treatment;
use App\Support\Journal;
use App\Support\NameResolver;
use App\Support\ResolutionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Interní API pro zápis a čtení záznamů (použití: AI agenti, skripty). Token je vázaný na včelařství.
 */
class RecordController extends Controller
{
    public function locations(): JsonResponse
    {
        Gate::authorize(TenantPermission::LocationsView->value);

        return response()->json(['data' => Location::orderBy('name')->get(['id', 'name', 'latitude', 'longitude'])]);
    }

    public function hives(): JsonResponse
    {
        Gate::authorize(TenantPermission::HivesView->value);

        return response()->json(['data' => Hive::with('location:id,name')->orderBy('name')->get(['id', 'name', 'code', 'description', 'location_id'])]);
    }

    public function harvests(Request $request): JsonResponse
    {
        Gate::authorize(TenantPermission::HarvestsView->value);

        $rows = Harvest::with(['location:id,name', 'hive:id,name'])
            ->when($request->integer('year'), fn ($q, $y) => $q->whereYear('harvested_on', $y))
            ->orderByDesc('harvested_on')->limit(200)->get();

        return response()->json(['data' => $rows]);
    }

    public function storeHarvest(Request $request, RecordHarvest $action): JsonResponse
    {
        Gate::authorize(TenantPermission::HarvestsManage->value);

        try {
            $harvest = $action->handle($request->all(), $request->user());
        } catch (ResolutionException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $harvest->load(['location:id,name', 'hive:id,name'])], 201);
    }

    public function journal(Request $request): JsonResponse
    {
        Gate::authorize(TenantPermission::JournalView->value);

        try {
            $entries = Journal::entries([
                'hive' => $request->filled('hive') ? NameResolver::hive($request->string('hive')->value()) : null,
                'location' => $request->filled('location') ? NameResolver::location($request->string('location')->value()) : null,
                'year' => $request->integer('year') ?: null,
            ], 200);
        } catch (ResolutionException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $entries]);
    }

    public function storeJournal(Request $request, RecordIntervention $action): JsonResponse
    {
        Gate::authorize(TenantPermission::JournalManage->value);

        try {
            $count = $action->handle($request->all(), $request->user());
        } catch (ResolutionException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => ['recorded' => $count]], 201);
    }

    public function treatments(Request $request): JsonResponse
    {
        Gate::authorize(TenantPermission::TreatmentsView->value);

        $rows = Treatment::with(['location:id,name', 'hive:id,name'])
            ->when($request->integer('year'), fn ($q, $y) => $q->whereYear('treated_on', $y))
            ->orderByDesc('treated_on')->limit(200)->get();

        return response()->json(['data' => $rows]);
    }

    public function storeTreatment(Request $request, RecordTreatment $action): JsonResponse
    {
        Gate::authorize(TenantPermission::TreatmentsManage->value);

        try {
            $treatment = $action->handle($request->all(), $request->user());
        } catch (ResolutionException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['data' => $treatment->load(['location:id,name', 'hive:id,name'])], 201);
    }
}
