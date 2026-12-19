<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\Location;
use App\Models\WeightAlert;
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
            'alerts' => $canView ? WeightAlert::with('hive:id,name')
                ->where('detected_at', '>=', now()->subDays(7))->latest('detected_at')->limit(10)->get()
                ->map(fn (WeightAlert $a) => [
                    'id' => $a->id,
                    'hive_id' => $a->hive_id,
                    'hive' => $a->hive?->name,
                    'drop_g' => $a->drop_g,
                    'before_g' => $a->before_g,
                    'after_g' => $a->after_g,
                    'detected_at' => $a->detected_at->toIso8601String(),
                ]) : [],
            'stats' => $canView ? [
                'locations' => Location::count(),
                'devices' => Device::count(),
                'silent_devices' => Device::silent()->count(),
                'silent_after_hours' => (int) config('beemon.silent_after_hours'),
            ] : null,
        ]);
    }
}
