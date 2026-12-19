<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\TenantPermission;
use App\Http\Controllers\Controller;
use App\Support\SeasonOverview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SeasonController extends Controller
{
    public function __invoke(Request $request): Response
    {
        Gate::authorize(TenantPermission::HivesView->value);
        Gate::authorize(TenantPermission::HarvestsView->value);

        $available = SeasonOverview::years();
        $year = in_array((int) $request->query('year'), $available, true) ? (int) $request->query('year') : $available[0];

        return Inertia::render('season/index', [
            ...(new SeasonOverview($year))->build(),
            'availableYears' => $available,
        ]);
    }
}
