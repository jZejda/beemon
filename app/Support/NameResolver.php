<?php

namespace App\Support;

use App\Models\Hive;
use App\Models\Location;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Najde stanoviště nebo úl podle ID, přesného názvu, nebo jednoznačné části názvu.
 * Hodí se pro AI, které zná jen název ("louka", "úl 2"). Hledá se jen v aktuálním včelařství.
 */
class NameResolver
{
    public static function location(string|int $value): Location
    {
        return self::find(Location::query(), $value, 'stanoviště');
    }

    public static function hive(string|int $value, ?Location $in = null): Hive
    {
        return self::find(Hive::query()->when($in, fn (Builder $q) => $q->where('location_id', $in->id)), $value, 'úl', ['code']);
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  list<string>  $alsoExact  další sloupce, ve kterých se hledá přesná shoda (např. označení úlu)
     * @return TModel
     */
    private static function find(Builder $query, string|int $value, string $label, array $alsoExact = []): Model
    {
        $value = trim((string) $value);

        if ($value === '') {
            throw new ResolutionException("Chybí {$label}.");
        }

        if (ctype_digit($value) && ($byId = (clone $query)->find((int) $value))) {
            return $byId;
        }

        $exact = (clone $query)->where(function (Builder $q) use ($value, $alsoExact) {
            $q->where('name', $value);
            foreach ($alsoExact as $column) {
                $q->orWhere($column, $value);
            }
        })->get();
        if ($exact->count() === 1) {
            return $exact->first();
        }

        $matches = $exact->isNotEmpty()
            ? $exact
            : (clone $query)->where('name', 'like', '%'.addcslashes($value, '%_\\').'%')->get();

        if ($matches->count() === 1) {
            return $matches->first();
        }

        if ($matches->count() > 1) {
            throw new ResolutionException(
                "Název „{$value}“ odpovídá víc položek ({$label}): ".$matches->pluck('name')->take(10)->implode(', ').'. Upřesni název nebo použij ID.'
            );
        }

        $available = (clone $query)->orderBy('name')->limit(20)->pluck('name')->implode(', ');

        throw new ResolutionException("Nenašel jsem {$label} „{$value}“. Dostupné: ".($available ?: 'žádné').'.');
    }
}
