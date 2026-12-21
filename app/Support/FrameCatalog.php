<?php

namespace App\Support;

use App\Enums\FrameSize;
use App\Models\CustomFrameSize;
use Illuminate\Support\Collection;

/**
 * Rámkové míry aktuálního včelařství: výchozí z FrameSize a vlastní. Oblíbené jsou první.
 */
class FrameCatalog
{
    /** @return Collection<string, array{code: string, label: string, dimensions: string, height: float, footprint: string, favorite: bool, custom_id: int|null}> */
    public static function all(): Collection
    {
        $rows = CustomFrameSize::orderBy('name')->get();
        $favorites = $rows->where('favorite', true)->map->code()->all();

        $presets = collect(FrameSize::cases())->map(fn (FrameSize $s) => self::entry(
            $s->value, $s->tradeName(), $s->width(), $s->height(), $s->footprint(), in_array($s->value, $favorites, true),
        ));

        $custom = $rows->whereNull('preset')->values()->map(fn (CustomFrameSize $c) => self::entry(
            $c->code(), $c->name, (float) $c->width, (float) $c->height, (string) (float) $c->width, $c->favorite, $c->id,
        ));

        return $presets->toBase()->merge($custom)->sortByDesc('favorite')->values()->keyBy('code');
    }

    /** @return array{code: string, label: string, dimensions: string, height: float, footprint: string, favorite: bool, custom_id: int|null} */
    private static function entry(string $code, ?string $name, float $width, float $height, string $footprint, bool $favorite, ?int $customId = null): array
    {
        $dimensions = str_replace('.', ',', "{$width}×{$height}");

        return [
            'code' => $code,
            'label' => $name ? "{$dimensions} {$name}" : $dimensions,
            'dimensions' => $dimensions,
            'height' => $height,
            'footprint' => $footprint,
            'favorite' => $favorite,
            'custom_id' => $customId,
        ];
    }
}
