<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int $hive_id
 * @property int $device_id
 * @property Carbon $measured_at
 * @property int $weight_g
 * @property string|null $temperature_c
 * @property string|null $battery_v
 */
#[Fillable(['hive_id', 'device_id', 'measured_at', 'weight_g', 'temperature_c', 'battery_v'])]
class WeightReading extends Model
{
    use BelongsToTenant;

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'measured_at' => 'datetime',
            'weight_g' => 'integer',
        ];
    }

    /** @return BelongsTo<Hive, $this> */
    public function hive(): BelongsTo
    {
        return $this->belongsTo(Hive::class);
    }
}
