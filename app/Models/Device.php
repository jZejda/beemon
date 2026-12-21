<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Váha pod úlem, která posílá měření přes API.
 *
 * @property int $id
 * @property int $tenant_id
 * @property int $hive_id
 * @property int|null $gateway_id
 * @property string|null $channel
 * @property string $name
 * @property string|null $api_key_hash
 * @property string|null $api_key_hint
 * @property bool $active
 * @property CarbonInterface|null $last_seen_at
 * @property CarbonInterface|null $silent_notified_at
 */
#[Fillable(['hive_id', 'name', 'active'])]
class Device extends Model
{
    use BelongsToTenant;

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'last_seen_at' => 'datetime',
            'silent_notified_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Hive, $this> */
    public function hive(): BelongsTo
    {
        return $this->belongsTo(Hive::class);
    }

    /** @return BelongsTo<Gateway, $this> */
    public function gateway(): BelongsTo
    {
        return $this->belongsTo(Gateway::class);
    }

    /**
     * Aktivní váhy, které se neozvaly déle než zadaný počet hodin (nebo se nikdy neozvaly a jsou starší).
     *
     * @param  Builder<Device>  $query
     */
    public function scopeSilent(Builder $query, ?int $hours = null): void
    {
        $threshold = now()->subHours($hours ?? config('beemon.silent_after_hours'));

        $query->where('devices.active', true)
            // Vypnutá brána: její váhy mlčí záměrně.
            ->where(fn (Builder $q) => $q->whereNull('devices.gateway_id')
                ->orWhereIn('devices.gateway_id', fn ($sub) => $sub->select('id')->from('gateways')->where('active', true)))
            ->where(fn (Builder $q) => $q
                ->where('devices.last_seen_at', '<', $threshold)
                ->orWhere(fn (Builder $q) => $q->whereNull('devices.last_seen_at')->where('devices.created_at', '<', $threshold)));
    }

    public function isSilent(): bool
    {
        $threshold = now()->subHours(config('beemon.silent_after_hours'));

        return $this->active && ($this->last_seen_at ?? $this->created_at)?->lt($threshold);
    }

    public static function hashKey(string $plainKey): string
    {
        return hash('sha256', $plainKey);
    }

    /**
     * Vygeneruje nový klíč. Čitelnou podobu vrací jen tato metoda, v DB zůstane hash.
     * Klíč má vysokou entropii, takže stačí rychlý SHA-256 (bcrypt by zbytečně zpomaloval každé měření).
     */
    public function issueKey(): string
    {
        $plain = 'bmk_'.Str::random(40);

        $this->api_key_hash = self::hashKey($plain);
        $this->api_key_hint = substr($plain, 0, 8);

        return $plain;
    }
}
