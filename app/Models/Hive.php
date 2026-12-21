<?php

namespace App\Models;

use App\Enums\InterventionType;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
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

    /** @return HasMany<Intervention, $this> */
    public function interventions(): HasMany
    {
        return $this->hasMany(Intervention::class);
    }

    /**
     * Přesuny od nejstaršího.
     *
     * @return Collection<int, Intervention>
     */
    public function locationHistory(): Collection
    {
        return $this->interventions()->where('type', InterventionType::Move)->orderBy('occurred_on')->orderBy('id')->get();
    }

    /**
     * Stanoviště, na kterém úl stál v daný den (v den přesunu už cílové).
     *
     * @param  Collection<int, Intervention>|null  $history
     */
    public function locationOn(string $date, ?Collection $history = null): int
    {
        $history ??= $this->locationHistory();
        $last = $history->last(fn (Intervention $move) => $move->occurred_on->toDateString() <= $date);

        if ($last) {
            return $last->location_id ?? $this->location_id;
        }

        return $history->first()->from_location_id ?? $this->location_id;
    }

    protected static function booted(): void
    {
        // Přesun přes editaci úlu se zapíše do deníku s dnešním datem.
        static::updated(function (Hive $hive): void {
            if ($hive->wasChanged('location_id')) {
                Intervention::create([
                    'hive_id' => $hive->id,
                    'location_id' => $hive->location_id,
                    'from_location_id' => $hive->getPrevious()['location_id'] ?? null,
                    'type' => InterventionType::Move,
                    'occurred_on' => today(),
                    'created_by' => auth()->id(),
                ]);
            }
        });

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
