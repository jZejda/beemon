<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Nástavek.
 *
 * @property int $id
 * @property int $tenant_id
 * @property string $code
 * @property string $frame_size kód míry, viz App\Support\FrameCatalog
 * @property int $frames počet rámků, které se do nástavku vejdou
 * @property CarbonInterface|null $retired_on
 * @property string|null $note
 */
#[Fillable(['code', 'frame_size', 'frames', 'note', 'retired_on'])]
class Box extends Model
{
    use BelongsToTenant;

    public const DEFAULT_FRAMES = 11;

    protected function casts(): array
    {
        return ['retired_on' => 'date'];
    }

    /** @return HasMany<BoxPlacement, $this> */
    public function placements(): HasMany
    {
        return $this->hasMany(BoxPlacement::class);
    }
}
