<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Váha pod úlem, která posílá měření přes API.
 *
 * @property int $id
 * @property int $tenant_id
 * @property int $hive_id
 * @property string $name
 * @property string $api_key_hash
 * @property string $api_key_hint
 * @property bool $active
 * @property Carbon|null $last_seen_at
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
        ];
    }

    /** @return BelongsTo<Hive, $this> */
    public function hive(): BelongsTo
    {
        return $this->belongsTo(Hive::class);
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
