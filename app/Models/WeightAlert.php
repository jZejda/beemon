<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Zaznamenaný prudký úbytek váhy úlu.
 *
 * @property int $id
 * @property int $tenant_id
 * @property int $hive_id
 * @property int $before_g
 * @property int $after_g
 * @property int $drop_g
 * @property Carbon $detected_at
 * @property Carbon|null $notified_at
 */
#[Fillable(['hive_id', 'before_g', 'after_g', 'drop_g', 'detected_at', 'notified_at'])]
class WeightAlert extends Model
{
    use BelongsToTenant;

    protected function casts(): array
    {
        return ['detected_at' => 'datetime', 'notified_at' => 'datetime'];
    }

    /** @return BelongsTo<Hive, $this> */
    public function hive(): BelongsTo
    {
        return $this->belongsTo(Hive::class);
    }
}
