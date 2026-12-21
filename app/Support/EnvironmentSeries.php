<?php

namespace App\Support;

use App\Models\EnvironmentReading;
use App\Models\Gateway;
use Illuminate\Support\Collection;

/**
 * Teplota a vlhkost pro grafy, každá brána zvlášť (jedna může stát ve stínu, druhá na slunci).
 */
class EnvironmentSeries
{
    private const CHART_POINTS = 300;

    /**
     * @param  'location_id'|'gateway_id'  $column
     * @return array<int, array<string, mixed>>
     */
    public static function by(string $column, int $id, int $seconds): array
    {
        $bucket = max(1, intdiv($seconds, self::CHART_POINTS));

        $readings = EnvironmentReading::where($column, $id)
            ->where('measured_at', '>=', now()->subSeconds($seconds))
            ->where(fn ($q) => $q->whereNotNull('temperature_c')->orWhereNotNull('humidity_pct'))
            ->orderBy('measured_at')
            ->get();

        $names = Gateway::pluck('name', 'id');

        return $readings->groupBy('gateway_id')->map(fn (Collection $rows, $gatewayId) => [
            'gateway_id' => (int) $gatewayId,
            'name' => $names[$gatewayId] ?? 'Odstraněná brána',
            'points' => $rows
                ->groupBy(fn (EnvironmentReading $r) => intdiv($r->measured_at->getTimestamp(), $bucket))
                ->map(fn (Collection $group) => [
                    't' => $group->first()->measured_at->toIso8601String(),
                    'temperature_c' => self::average($group, 'temperature_c'),
                    'humidity_pct' => self::average($group, 'humidity_pct'),
                ])
                ->values()
                ->all(),
        ])->values()->all();
    }

    /** @param  Collection<int, EnvironmentReading>  $rows */
    private static function average(Collection $rows, string $field): ?float
    {
        $values = $rows->pluck($field)->filter(fn ($v) => $v !== null);

        return $values->isEmpty() ? null : round((float) $values->avg(), 1);
    }
}
