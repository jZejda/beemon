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
                'silent_devices' => Device::silent()->count(),
                'silent_after_hours' => (int) config('beemon.silent_after_hours'),
            ] : null,
        ]);
    }
}
