<?php

namespace App\Actions\Monitoring;

use App\Models\Harvest;
use App\Models\Hive;
use App\Models\WeightAlert;
use Illuminate\Support\Collection;

/**
 * Najde úly v aktuálním včelařství, jejichž váha prudce klesla. Medián předchozích hodin dělá
 * detekci odolnou vůči jednomu odlehlému měření, denní kolísání (desítky až stovky gramů) se prahem ztratí.
 */
class DetectWeightDrops
{
    /** Nejnovější měření nesmí být starší, jinak jde o mlčící váhu (řeší jiné upozornění). */
    private const MAX_AGE_MINUTES = 90;

    /** Kolik minut před nejnovějším měřením se ještě počítá do „aktuální“ váhy. */
    private const CURRENT_SPAN_MINUTES = 20;

    /** Mezera mezi „aktuálním“ a „původním“ stavem, aby se pokles nemíchal s baseline. */
    private const GAP_MINUTES = 30;

    /** @return Collection<int, WeightAlert> nově vytvořená upozornění */
    public function handle(): Collection
    {
        $thresholdG = (int) round(config('beemon.weight_drop_kg') * 1000);
        $window = (int) config('beemon.weight_drop_window_hours');
        $created = collect();

        foreach (Hive::with('location:id,name')->get() as $hive) {
            $latest = $hive->readings()->latest('measured_at')->first(['device_id', 'measured_at', 'weight_g']);

            if (! $latest || $latest->measured_at->lt(now()->subMinutes(self::MAX_AGE_MINUTES))) {
                continue;
            }

            // Porovnává se jen tatáž váha: po přesunu nebo výměně by rozdíl mezi váhami vypadal jako úbytek.
            $readings = $hive->readings()
                ->where('device_id', $latest->device_id)
                ->where('measured_at', '>=', $latest->measured_at->subHours($window))
                ->orderBy('measured_at')
                ->get(['measured_at', 'weight_g']);

            $recent = $readings->where('measured_at', '>=', $latest->measured_at->subMinutes(self::CURRENT_SPAN_MINUTES));
            $base = $readings->where('measured_at', '<', $latest->measured_at->subMinutes(self::GAP_MINUTES));

            if ($recent->isEmpty() || $base->count() < 2) {
                continue;
            }

            $after = (int) round($recent->pluck('weight_g')->median());
            $before = (int) round($base->pluck('weight_g')->median());
            $drop = $before - $after;

            if ($drop < $thresholdG || $this->recentlyAlerted($hive) || $this->explainedByHarvest($hive)) {
                continue;
            }

            $created->push(WeightAlert::create([
                'hive_id' => $hive->id,
                'before_g' => $before,
                'after_g' => $after,
                'drop_g' => $drop,
                'detected_at' => $latest->measured_at,
            ])->setRelation('hive', $hive));
        }

        return $created;
    }

    private function recentlyAlerted(Hive $hive): bool
    {
        return WeightAlert::where('hive_id', $hive->id)
            ->where('detected_at', '>=', now()->subHours((int) config('beemon.weight_drop_cooldown_hours')))
            ->exists();
    }

    /** Vytočení medu (sundané nástavky) úbytek vysvětlí, takže se nehlásí. */
    private function explainedByHarvest(Hive $hive): bool
    {
        return Harvest::where('harvested_on', '>=', today()->subDay())
            ->where(fn ($q) => $q->where('hive_id', $hive->id)
                ->orWhere(fn ($q) => $q->whereNull('hive_id')->where('location_id', $hive->location_id)))
            ->exists();
    }
}
