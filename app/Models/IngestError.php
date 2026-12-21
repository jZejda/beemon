<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Záměrně bez BelongsToTenant: záznam nemusí patřit žádnému včelařství, filtruje se ručně.
 *
 * @property int $id
 * @property int|null $tenant_id
 * @property int|null $device_id
 * @property int|null $gateway_id
 * @property string $endpoint
 * @property int $status
 * @property string $reason
 * @property string|null $key_hint
 * @property string|null $payload
 * @property string|null $ip
 * @property CarbonInterface $created_at
 */
#[Fillable(['tenant_id', 'device_id', 'gateway_id', 'endpoint', 'status', 'reason', 'key_hint', 'payload', 'ip'])]
class IngestError extends Model
{
    public const UPDATED_AT = null;

    public const KEEP_DAYS = 30;

    protected function casts(): array
    {
        return ['created_at' => 'datetime', 'status' => 'integer'];
    }

    /** @return BelongsTo<Device, $this> */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    /** @return BelongsTo<Gateway, $this> */
    public function gateway(): BelongsTo
    {
        return $this->belongsTo(Gateway::class);
    }
}
