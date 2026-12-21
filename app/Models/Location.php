<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $tenant_id
 * @property string $name
 * @property string|null $note
 * @property string|null $latitude
 * @property string|null $longitude
 */
#[Fillable(['name', 'note', 'latitude', 'longitude'])]
class Location extends Model
{
    use BelongsToTenant;

    /** @return HasMany<Hive, $this> */
    public function hives(): HasMany
    {
        return $this->hasMany(Hive::class);
    }

    /** @return HasMany<Gateway, $this> */
    public function gateways(): HasMany
    {
        return $this->hasMany(Gateway::class);
    }
}
