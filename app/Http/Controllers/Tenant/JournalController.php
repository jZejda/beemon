<?php

namespace App\Http\Controllers\Tenant;

use App\Actions\Records\RecordIntervention;
use App\Enums\TenantPermission;
use App\Http\Controllers\Controller;
use App\Models\Hive;
use App\Models\Intervention;
use App\Models\Location;
use App\Support\Journal;
use App\Support\JournalForm;
use App\Support\ResolutionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class JournalController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize(TenantPermission::JournalView->value);

        $hive = $request->integer('hive') ? Hive::find($request->integer('hive')) : null;
        $location = $request->integer('location') ? Location::find($request->integer('location')) : null;
        $year = $request->integer('year') ?: null;

        return Inertia::render('journal/index', [
            'entries' => Journal::entries(compact('hive', 'location', 'year')),
            'filters' => ['hive' => $hive?->id, 'location' => $location?->id, 'year' => $year],
            'form' => JournalForm::data(),
        ]);
    }

    public function store(Request $request, RecordIntervention $action): RedirectResponse
    {
        Gate::authorize(TenantPermission::JournalManage->value);

        try {
            $action->handle($request->only(['type', 'hives', 'occurred_on', 'note', 'data', 'related_hive', 'to_location']), $request->user());
        } catch (ResolutionException $e) {
            return back()->withErrors(['hives' => $e->getMessage()]);
        }

        return back();
    }

    public function destroy(Intervention $intervention): RedirectResponse
    {
        Gate::authorize(TenantPermission::JournalManage->value);

        $intervention->delete();

        return back();
    }
}
