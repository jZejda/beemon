<?php

namespace App\Support;

use App\Enums\InterventionType;
use App\Enums\TenantPermission;
use App\Models\Harvest;
use App\Models\Hive;
use App\Models\Intervention;
use App\Models\Location;
use App\Models\Treatment;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

/**
 * Časová osa včelařství: zásahy, ošetření a med dohromady.
 */
class Journal
{
    /**
     * @param  array{hive?: Hive|null, location?: Location|null, year?: int|null}  $filters
     * @return Collection<int, array{key: string, kind: string, id: int, date: string, type: string, label: string, hive: string|null, location: string|null, summary: string, note: string|null}>
     */
    public static function entries(array $filters = [], int $limit = 500): Collection
    {
        $hive = $filters['hive'] ?? null;
        $location = $filters['location'] ?? null;
        $year = $filters['year'] ?? null;
        $entries = collect();

        $interventions = Intervention::with(['hive:id,name', 'relatedHive:id,name', 'location:id,name', 'fromLocation:id,name'])
            ->when($hive, fn ($q) => $q->where(fn ($q) => $q->where('hive_id', $hive->id)->orWhere('related_hive_id', $hive->id)))
            ->when($location, fn ($q) => $q->where(fn ($q) => $q->where('location_id', $location->id)->orWhere('from_location_id', $location->id)))
            ->when($year, fn ($q) => $q->whereYear('occurred_on', $year))
            ->orderByDesc('occurred_on')->orderByDesc('id')->limit($limit)->get();

        foreach ($interventions as $i) {
            $summary = $i->type->summary($i->data ?? []);

            if ($i->type === InterventionType::Move) {
                $summary = ($i->fromLocation->name ?? '?').' → '.($i->location->name ?? '?');
            } elseif ($i->relatedHive) {
                $summary = trim("{$i->hive?->name} → {$i->relatedHive->name}. {$summary}", ' .');
            }

            $entries->push([
                'key' => "i{$i->id}", 'kind' => 'intervention', 'id' => $i->id,
                'date' => $i->occurred_on->toDateString(), 'type' => $i->type->value, 'label' => $i->type->label(),
                'hive' => $i->hive?->name, 'location' => $i->location?->name,
                'summary' => $summary, 'note' => $i->note,
            ]);
        }

        // Záznam za celé stanoviště patří k úlu, jen když na něm v ten den stál.
        $history = $hive ? $hive->locationHistory() : null;
        $forHive = fn ($q) => $q->where(fn ($q) => $q->where('hive_id', $hive?->id)->orWhereNull('hive_id'));
        $stoodThere = fn (?int $hiveId, int $locationId, string $date) => ! $hive || $hiveId !== null || $hive->locationOn($date, $history) === $locationId;

        if (Gate::allows(TenantPermission::TreatmentsView->value)) {
            $rows = Treatment::with(['hive:id,name', 'location:id,name'])
                ->when($hive, $forHive)
                ->when($location, fn ($q) => $q->where('location_id', $location->id))
                ->when($year, fn ($q) => $q->whereYear('treated_on', $year))
                ->orderByDesc('treated_on')->limit($limit)->get();

            foreach ($rows as $t) {
                if (! $stoodThere($t->hive_id, $t->location_id, $t->treated_on->toDateString())) {
                    continue;
                }

                $entries->push([
                    'key' => "t{$t->id}", 'kind' => 'treatment', 'id' => $t->id,
                    'date' => $t->treated_on->toDateString(), 'type' => 'treatment', 'label' => 'Ošetření',
                    'hive' => $t->hive?->name, 'location' => $t->location?->name,
                    'summary' => collect([
                        $t->product,
                        $t->dose ? "dávka {$t->dose}" : null,
                        $t->batch ? "šarže {$t->batch}" : null,
                        $t->withdrawal_days !== null ? "ochranná lhůta {$t->withdrawal_days} dní" : null,
                    ])->filter()->implode(', '),
                    'note' => $t->note,
                ]);
            }
        }

        if (Gate::allows(TenantPermission::HarvestsView->value)) {
            $rows = Harvest::with(['hive:id,name', 'location:id,name'])
                ->when($hive, $forHive)
                ->when($location, fn ($q) => $q->where('location_id', $location->id))
                ->when($year, fn ($q) => $q->whereYear('harvested_on', $year))
                ->orderByDesc('harvested_on')->limit($limit)->get();

            foreach ($rows as $h) {
                if (! $stoodThere($h->hive_id, $h->location_id, $h->harvested_on->toDateString())) {
                    continue;
                }

                $entries->push([
                    'key' => "h{$h->id}", 'kind' => 'harvest', 'id' => $h->id,
                    'date' => $h->harvested_on->toDateString(), 'type' => 'harvest', 'label' => 'Med',
                    'hive' => $h->hive?->name, 'location' => $h->location?->name,
                    'summary' => trim((float) $h->amount_kg.' kg '.$h->honey_type),
                    'note' => $h->note,
                ]);
            }
        }

        return $entries->sortByDesc('date')->take($limit)->values();
    }
}
