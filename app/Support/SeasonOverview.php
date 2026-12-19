<?php

namespace App\Support;

use App\Models\Harvest;
use App\Models\Hive;
use App\Models\Location;
use App\Models\Treatment;
use App\Models\WeightReading;

/**
 * Souhrn sezóny (kalendářního roku) pro aktuální včelařství. Časy měření jsou v UTC.
 */
class SeasonOverview
{
    public function __construct(private readonly int $year) {}

    /**
     * Roky, pro které existují data (plus aktuální), nejnovější první.
     *
     * @return list<int>
     */
    public static function years(): array
    {
        $dates = collect([
            Harvest::min('harvested_on'),
            Treatment::min('treated_on'),
            WeightReading::min('measured_at'),
        ])->filter();

        $first = $dates->isEmpty() ? now()->year : (int) substr((string) $dates->min(), 0, 4);

        return range(now()->year, min($first, now()->year));
    }

    /** @return array<string, mixed> */
    public function build(): array
    {
        $harvests = Harvest::query()->whereYear('harvested_on', $this->year);
        $totalHoney = (float) (clone $harvests)->sum('amount_kg');

        return [
            'year' => $this->year,
            'totals' => [
                'honey_kg' => round($totalHoney, 2),
                'harvests' => (clone $harvests)->count(),
                'treatments' => Treatment::whereYear('treated_on', $this->year)->count(),
                'hives' => Hive::count(),
                'honey_per_hive_kg' => Hive::count() > 0 ? round($totalHoney / Hive::count(), 2) : null,
            ],
            'months' => $this->months(),
            'locations' => $this->locations(),
            'hives' => $this->hives(),
            'years' => $this->yearlyHoney(),
        ];
    }

    /**
     * Vytočený med po měsících (vždy 12 položek).
     *
     * @return array<int, array{month: int, honey_kg: float}>
     */
    private function months(): array
    {
        $byMonth = Harvest::query()
            ->whereYear('harvested_on', $this->year)
            ->selectRaw('MONTH(harvested_on) AS month, SUM(amount_kg) AS kg')
            ->groupBy('month')->pluck('kg', 'month');

        return collect(range(1, 12))
            ->map(fn (int $m) => ['month' => $m, 'honey_kg' => round((float) ($byMonth[$m] ?? 0), 2)])
            ->all();
    }

    /** @return array<int, array<string, mixed>> */
    private function locations(): array
    {
        $honey = Harvest::whereYear('harvested_on', $this->year)
            ->selectRaw('location_id, SUM(amount_kg) AS kg, COUNT(*) AS n')->groupBy('location_id')->get()->keyBy('location_id');
        $treatments = Treatment::whereYear('treated_on', $this->year)
            ->selectRaw('location_id, COUNT(*) AS n')->groupBy('location_id')->pluck('n', 'location_id');

        return Location::withCount('hives')->orderBy('name')->get()->map(fn (Location $l) => [
            'id' => $l->id,
            'name' => $l->name,
            'hives' => $l->hives_count,
            'honey_kg' => round((float) ($honey[$l->id]->kg ?? 0), 2),
            'harvests' => (int) ($honey[$l->id]->n ?? 0),
            'treatments' => (int) ($treatments[$l->id] ?? 0),
        ])->values()->all();
    }

    /**
     * Váhy úlů v roce: počáteční, nejvyšší a koncová. Přírůstek k vrcholu ukazuje sílu snůšky
     * (čistá změna je po vytočení medu záporná, proto obě čísla).
     *
     * @return array<int, array<string, mixed>>
     */
    private function hives(): array
    {
        $from = now()->setDate($this->year, 1, 1)->startOfDay();
        $to = $from->copy()->endOfYear();

        $honeyByHive = Harvest::whereYear('harvested_on', $this->year)->whereNotNull('hive_id')
            ->selectRaw('hive_id, SUM(amount_kg) AS kg')->groupBy('hive_id')->pluck('kg', 'hive_id');

        return Hive::with('location:id,name')->orderBy('name')->get()->map(function (Hive $hive) use ($from, $to, $honeyByHive) {
            $q = fn () => $hive->readings()->whereBetween('measured_at', [$from, $to]);

            $first = $q()->orderBy('measured_at')->first(['weight_g']);
            $last = $q()->orderByDesc('measured_at')->first(['weight_g']);
            $peak = $q()->orderByDesc('weight_g')->first(['weight_g', 'measured_at']);

            return [
                'id' => $hive->id,
                'name' => $hive->name,
                'location' => $hive->location?->name,
                'start_g' => $first?->weight_g,
                'peak_g' => $peak?->weight_g,
                'peak_at' => $peak?->measured_at->toDateString(),
                'end_g' => $last?->weight_g,
                'peak_gain_g' => $first && $peak ? $peak->weight_g - $first->weight_g : null,
                'net_g' => $first && $last ? $last->weight_g - $first->weight_g : null,
                'honey_kg' => round((float) ($honeyByHive[$hive->id] ?? 0), 2),
            ];
        })->values()->all();
    }

    /**
     * Med po letech pro srovnání.
     *
     * @return array<int, array{year: int, honey_kg: float, harvests: int}>
     */
    private function yearlyHoney(): array
    {
        $rows = Harvest::query()
            ->selectRaw('YEAR(harvested_on) AS year, SUM(amount_kg) AS kg, COUNT(*) AS n')
            ->groupBy('year')->orderByDesc('year')->get();

        return $rows->map(fn ($r) => [
            'year' => (int) $r->getAttribute('year'),
            'honey_kg' => round((float) $r->getAttribute('kg'), 2),
            'harvests' => (int) $r->getAttribute('n'),
        ])->all();
    }
}
