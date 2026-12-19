<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int $location_id
 * @property string $name
 * @property string|null $code
 * @property string $qr_token
 * @property string|null $description
 */
#[Fillable(['location_id', 'name', 'code', 'description'])]
class Hive extends Model
{
    use BelongsToTenant;

    protected static function booted(): void
    {
        static::creating(function (Hive $hive): void {
            if (! $hive->qr_token) {
                $hive->qr_token = self::newQrToken();
            }
        });
    }

    public static function newQrToken(): string
    {
        do {
            $token = Str::lower(Str::random(16));
        } while (self::withoutGlobalScopes()->where('qr_token', $token)->exists());

        return $token;
    }

    /** Adresa, kterou kóduje QR štítek na úlu: po přihlášení otevře detail úlu. */
    public function qrUrl(): string
    {
        return route('hives.scan', $this->qr_token);
    }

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
