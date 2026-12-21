<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

/**
 * Jednotka na stanovišti (ESP32 s GSM), na které je zapojeno víc vah a čidlo teploty a vlhkosti.
 *
 * @property int $id
 * @property int $tenant_id
 * @property int $location_id
 * @property string $name
 * @property string $api_key_hash
 * @property string $api_key_hint
 * @property bool $active
 * @property CarbonInterface|null $last_seen_at
 * @property CarbonInterface|null $silent_notified_at
 * @property array<string, string>|null $unknown_channels
 * @property CarbonInterface $created_at
 */
#[Fillable(['location_id', 'name', 'active'])]
class Gateway extends Model
{
    use BelongsToTenant;

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'last_seen_at' => 'datetime',
            'silent_notified_at' => 'datetime',
            'unknown_channels' => 'array',
        ];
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

    /** @return HasOne<EnvironmentReading, $this> */
    public function latestEnvironment(): HasOne
    {
        return $this->hasOne(EnvironmentReading::class)->latestOfMany('measured_at');
    }

    /** @param  Builder<Gateway>  $query */
    public function scopeSilent(Builder $query, ?int $hours = null): void
    {
        $threshold = now()->subHours($hours ?? config('beemon.silent_after_hours'));

        $query->where('gateways.active', true)->where(fn (Builder $q) => $q
            ->where('gateways.last_seen_at', '<', $threshold)
            ->orWhere(fn (Builder $q) => $q->whereNull('gateways.last_seen_at')->where('gateways.created_at', '<', $threshold)));
    }

    public function isSilent(): bool
    {
        $threshold = now()->subHours(config('beemon.silent_after_hours'));

        return $this->active && ($this->last_seen_at ?? $this->created_at)->lt($threshold);
    }

    /** Stejně jako u zařízení: čitelný klíč vrací jen tato metoda, v DB zůstane hash. */
    public function issueKey(): string
    {
        $plain = 'bmg_'.Str::random(40);

        $this->api_key_hash = Device::hashKey($plain);
        $this->api_key_hint = substr($plain, 0, 8);

        return $plain;
    }
}
