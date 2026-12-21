<?php

namespace App\Support;

use App\Enums\InterventionType;
use App\Enums\TenantPermission;
use App\Models\Hive;
use App\Models\Location;
use Illuminate\Support\Facades\Gate;

/** Podklady pro formulář zásahu (deník i detail úlu). */
class JournalForm
{
    /** @return array<string, mixed> */
    public static function data(): array
    {
        $canTreat = Gate::allows(TenantPermission::TreatmentsManage->value);

        return [
            'types' => collect(InterventionType::cases())
                ->filter(fn (InterventionType $t) => $t !== InterventionType::Treatment || $canTreat)
                ->map(fn (InterventionType $t) => [
                    'value' => $t->value,
                    'label' => $t->label(),
                    'relatedHive' => $t->relatedHive(),
                    'fields' => $t->fields(),
                ])->values(),
            'locations' => Location::orderBy('name')->get(['id', 'name']),
            'hives' => Hive::orderBy('name')->get(['id', 'name', 'code', 'location_id']),
        ];
    }
}
