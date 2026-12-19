<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\Location;
use App\Support\HiveOverview;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $canView = Gate::allows('hives.view');

        return Inertia::render('dashboard', [
            'hives' => $canView ? HiveOverview::all() : [],
            'stats' => $canView ? [
                'locations' => Location::count(),
                'devices' => Device::count(),
                'silent_devices' => Device::where('active', true)
                    ->where(fn ($q) => $q->whereNull('last_seen_at')->orWhere('last_seen_at', '<', now()->subHours(3)))
                    ->count(),
            ] : null,
        ]);
    }
}
