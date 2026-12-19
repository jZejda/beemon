<?php

namespace App\Http\Controllers\Tenant;

use App\Enums\TenantPermission;
use App\Http\Controllers\Controller;
use App\Models\Hive;
use App\Models\WeightReading;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Váhy více úlů v jednom grafu.
 */
class HiveCompareController extends Controller
{
    private const RANGES = ['24h' => 86400, '7d' => 604800, '30d' => 2592000, '90d' => 7776000];

    /** Kolik úlů najednou (víc čar je nečitelných). */
    private const MAX_HIVES = 8;

    private const CHART_POINTS = 300;

    public function __invoke(Request $request): Response
    {
        Gate::authorize(TenantPermission::HivesView->value);

        $range = array_key_exists((string) $request->query('range'), self::RANGES) ? $request->query('range') : '7d';
        $seconds = self::RANGES[$range];

        $all = Hive::with('location:id,name')->orderBy('name')->get(['id', 'name', 'location_id']);

        // Cizí a neexistující ID se ignorují (tenant scope). Bez výběru se vezmou první úly.
        $requested = collect($request->query('hives', []))->map(fn ($id) => (int) $id)->filter()->unique();
        $selected = $requested->isEmpty()
            ? $all->take(6)
            : $all->whereIn('id', $requested->all())->take(self::MAX_HIVES);

        /** @var list<int> $selectedIds */
        $selectedIds = $selected->pluck('id')->map(fn ($id) => (int) $id)->values()->all();

        return Inertia::render('hives/compare', [
            'hives' => $all->map(fn (Hive $h) => ['id' => $h->id, 'name' => $h->name, 'location' => $h->location?->name]),
            'selected' => $selectedIds,
            'range' => $range,
            'maxHives' => self::MAX_HIVES,
            'rows' => $this->rows($selectedIds, $seconds),
        ]);
    }

    /**
     * Řádky pro graf: {t: unix ms, <hiveId>: kg, ...}. Všechny úly sdílejí stejné časové koše,
     * takže čáry sedí na společné ose. Průměrování probíhá v databázi.
     *
     * @param  list<int>  $hiveIds
     * @return array<int, array<int|string, float|int>>
     */
    private function rows(array $hiveIds, int $seconds): array
    {
        if ($hiveIds === []) {
            return [];
        }

        $bucket = max(1, intdiv($seconds, self::CHART_POINTS));

        $readings = WeightReading::query()
            ->whereIn('hive_id', $hiveIds)
            ->where('measured_at', '>=', now()->subSeconds($seconds))
            ->selectRaw('hive_id, FLOOR(UNIX_TIMESTAMP(measured_at) / ?) AS bucket, AVG(weight_g) AS weight', [$bucket])
            ->groupBy('hive_id', 'bucket')
            ->orderBy('bucket')
            ->get();

        return $readings
            ->groupBy('bucket')
            ->map(function ($group, $bucketIndex) use ($bucket) {
                $row = ['t' => (int) $bucketIndex * $bucket * 1000];

                foreach ($group as $reading) {
                    $row[(string) $reading->hive_id] = round((float) $reading->getAttribute('weight') / 1000, 2);
                }

                return $row;
            })
            ->sortBy('t')
            ->values()
            ->all();
    }
}
