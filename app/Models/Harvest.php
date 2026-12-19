<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Vytočený med.
 *
 * @property int $id
 * @property int $tenant_id
 * @property int $location_id
 * @property int|null $hive_id
 * @property int|null $created_by
 * @property Carbon $harvested_on
 * @property string $amount_kg
 * @property string|null $honey_type
 * @property string|null $note
 */
#[Fillable(['location_id', 'hive_id', 'created_by', 'harvested_on', 'amount_kg', 'honey_type', 'note'])]
class Harvest extends Model
{
    use BelongsToTenant;

    protected function casts(): array
    {
        return ['harvested_on' => 'date'];
    }

    /** @return BelongsTo<Location, $this> */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /** @return BelongsTo<Hive, $this> */
    public function hive(): BelongsTo
    {
        return $this->belongsTo(Hive::class);
    }
}
