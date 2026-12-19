<?php

namespace App\Support;

use App\Models\Hive;
use App\Models\WeightReading;

class HiveOverview
{
    /**
     * Úly aktuálního včelařství s posledním vážením a změnou za 24 hodin.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function all(): array
    {
        return Hive::query()
            ->with(['location:id,name', 'latestReading'])
            ->select('hives.*')
            ->addSelect([
                'weight_24h_ago' => WeightReading::query()
                    ->select('weight_g')
                    ->whereColumn('hive_id', 'hives.id')
                    ->where('measured_at', '>=', now()->subDay())
                    ->orderBy('measured_at')
                    ->limit(1),
            ])
            ->orderBy('name')
            ->get()
            ->map(function (Hive $hive) {
                $latest = $hive->latestReading;

                return [
                    'id' => $hive->id,
                    'name' => $hive->name,
                    'code' => $hive->code,
                    'description' => $hive->description,
                    'location_id' => $hive->location_id,
                    'location' => $hive->location?->name,
                    'weight_g' => $latest?->weight_g,
                    'temperature_c' => $latest?->temperature_c,
                    'measured_at' => $latest?->measured_at->toIso8601String(),
                    'change_24h_g' => ($latest && $hive->getAttribute('weight_24h_ago') !== null)
                        ? $latest->weight_g - (int) $hive->getAttribute('weight_24h_ago')
                        : null,
                ];
            })
            ->values()
            ->all();
    }
}
