<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $tenant_id
 * @property int $box_id
 * @property int $hive_id
 * @property int $position
 * @property string|null $orientation
 * @property int $frames
 * @property bool $excluder_above mřížka leží na tomto nástavku
 * @property CarbonInterface $from_date
 * @property CarbonInterface|null $to_date
 */
#[Fillable(['box_id', 'hive_id', 'position', 'orientation', 'frames', 'excluder_above', 'from_date', 'to_date'])]
class BoxPlacement extends Model
{
    use BelongsToTenant;

    public $timestamps = false;

    protected function casts(): array
    {
        return ['from_date' => 'date', 'to_date' => 'date', 'position' => 'integer', 'frames' => 'integer', 'excluder_above' => 'boolean'];
    }

    /** @return BelongsTo<Box, $this> */
    public function box(): BelongsTo
    {
        return $this->belongsTo(Box::class);
    }

    /** @return BelongsTo<Hive, $this> */
    public function hive(): BelongsTo
    {
        return $this->belongsTo(Hive::class);
    }

    /**
     * Stav na konci daného dne.
     *
     * @param  Builder<BoxPlacement>  $query
     */
    public function scopeOn(Builder $query, string $date): void
    {
        $query->whereDate('from_date', '<=', $date)
            ->where(fn (Builder $q) => $q->whereNull('to_date')->orWhereDate('to_date', '>', $date));
    }
}
