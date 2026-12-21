<?php

namespace App\Models;

use App\Enums\InterventionType;
use App\Models\Concerns\BelongsToTenant;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Zásah včelaře u jednoho včelstva (úlu).
 *
 * @property int $id
 * @property int $tenant_id
 * @property int $hive_id
 * @property int|null $related_hive_id
 * @property int|null $location_id
 * @property int|null $from_location_id
 * @property int|null $created_by
 * @property InterventionType $type
 * @property CarbonInterface $occurred_on
 * @property array<string, mixed>|null $data
 * @property string|null $note
 */
#[Fillable(['hive_id', 'related_hive_id', 'location_id', 'from_location_id', 'created_by', 'type', 'occurred_on', 'data', 'note'])]
class Intervention extends Model
{
    use BelongsToTenant;

    protected function casts(): array
    {
        return [
            'type' => InterventionType::class,
            'occurred_on' => 'date',
            'data' => 'array',
        ];
    }

    /** @return BelongsTo<Hive, $this> */
    public function hive(): BelongsTo
    {
        return $this->belongsTo(Hive::class);
    }

    /** @return BelongsTo<Hive, $this> */
    public function relatedHive(): BelongsTo
    {
        return $this->belongsTo(Hive::class, 'related_hive_id');
    }

    /** @return BelongsTo<Location, $this> */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /** @return BelongsTo<Location, $this> */
    public function fromLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'from_location_id');
    }
}
