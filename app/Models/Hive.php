<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int $location_id
 * @property string $name
 * @property string|null $note
 */
#[Fillable(['location_id', 'name', 'note'])]
class Hive extends Model
{
    use BelongsToTenant;

    /** @return BelongsTo<Location, $this> */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /** @return HasMany<Device, $this> */
    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    /** @return HasMany<WeightReading, $this> */
    public function readings(): HasMany
    {
        return $this->hasMany(WeightReading::class);
    }

    /** @return HasOne<WeightReading, $this> */
    public function latestReading(): HasOne
    {
        return $this->hasOne(WeightReading::class)->latestOfMany('measured_at');
    }
}
