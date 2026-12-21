<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Ošetření včelstev (léčení, krmení apod.).
 *
 * @property int $id
 * @property int $tenant_id
 * @property int $location_id
 * @property int|null $hive_id
 * @property int|null $created_by
 * @property Carbon $treated_on
 * @property string $product
 * @property string|null $batch
 * @property string|null $dose
 * @property string|null $supplier
 * @property int|null $withdrawal_days
 * @property string|null $note
 */
#[Fillable(['location_id', 'hive_id', 'created_by', 'treated_on', 'product', 'batch', 'dose', 'supplier', 'withdrawal_days', 'note'])]
class Treatment extends Model
{
    use BelongsToTenant;

    protected function casts(): array
    {
        return ['treated_on' => 'date'];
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
