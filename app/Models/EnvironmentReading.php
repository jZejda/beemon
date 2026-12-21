<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Teplota a vlhkost stanoviště změřená bránou (a napětí její baterie).
 *
 * @property int $id
 * @property int $tenant_id
 * @property int $location_id
 * @property int|null $gateway_id
 * @property CarbonInterface $measured_at
 * @property string|null $temperature_c
 * @property string|null $humidity_pct
 * @property string|null $battery_v
 */
#[Fillable(['location_id', 'gateway_id', 'measured_at', 'temperature_c', 'humidity_pct', 'battery_v'])]
class EnvironmentReading extends Model
{
    use BelongsToTenant;

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['measured_at' => 'datetime'];
    }
}
