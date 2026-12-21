<?php

namespace App\Actions\Records;

use App\Enums\InterventionType;
use App\Models\Box;
use App\Models\BoxPlacement;
use App\Models\Hive;
use App\Models\Intervention;
use App\Support\FrameCatalog;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Uloží nové uspořádání nástavků k danému dni: porovná ho s dosavadním, uzavře a otevře
 * umístění a ke každému změněnému úlu zapíše záznam do deníku.
 */
class ArrangeBoxes
{
    /**
     * @param  list<array{hive_id: int, boxes: list<array{id: int, orientation: string|null, frames: int|null, excluder: bool}>}>  $stacks  nástavky odspodu
     * @return int počet změněných úlů
     *
     * @throws ValidationException
     */
    public function handle(array $stacks, string $date, ?Authenticatable $user): int
    {
        $wanted = [];

        foreach ($stacks as $stack) {
            foreach ($stack['boxes'] as $index => $box) {
                if (isset($wanted[$box['id']])) {
                    $this->fail('Jeden nástavek nemůže být na dvou místech.');
                }

                $wanted[$box['id']] = [
                    'hive_id' => $stack['hive_id'],
                    'position' => $index + 1,
                    'orientation' => $box['orientation'],
                    'frames' => $box['frames'],
                    'excluder_above' => $box['excluder'],
                ];
            }
        }

        return DB::transaction(function () use ($stacks, $wanted, $date, $user) {
            $hiveIds = collect($stacks)->pluck('hive_id');
            $open = BoxPlacement::whereNull('to_date')
                ->where(fn ($q) => $q->whereIn('hive_id', $hiveIds)->orWhereIn('box_id', array_keys($wanted)))
                ->lockForUpdate()->get()->keyBy('box_id');

            // Úly, ze kterých se nástavek bere, i když nejsou mezi odeslanými.
            $hiveIds = $hiveIds->merge($open->pluck('hive_id'))->unique()->values();
            $boxes = Box::whereKey([...array_keys($wanted), ...$open->keys()])->get()->keyBy('id');

            $this->checkDate($date, $hiveIds, $boxes->keys());
            $this->checkFootprint($stacks, $boxes);

            $before = $this->stacks($hiveIds);

            foreach ($open->keys()->merge(array_keys($wanted))->unique() as $boxId) {
                $current = $open->get($boxId);
                $next = $wanted[$boxId] ?? null;

                if ($next) {
                    $box = $boxes->get($boxId) ?? $this->fail('Neznámý nástavek.');
                    $next['frames'] ??= $current->frames ?? $box->frames;
                    $box->update(['frames' => $next['frames']]);
                }

                if ($current && $next && $current->hive_id === $next['hive_id']
                    && $current->position === $next['position'] && $current->orientation === $next['orientation']
                    && $current->frames === $next['frames'] && $current->excluder_above === $next['excluder_above']) {
                    continue;
                }

                if ($current) {
                    // Umístění otevřené a zrušené týž den v historii nezůstává.
                    $current->from_date->toDateString() === $date ? $current->delete() : $current->update(['to_date' => $date]);
                }

                if ($next) {
                    BoxPlacement::create($next + ['box_id' => $boxId, 'from_date' => $date]);
                }
            }

            return $this->log($hiveIds, $before, $this->stacks($hiveIds), $boxes, $date, $user);
        });
    }

    /**
     * @param  Collection<int, int>  $hiveIds
     * @param  Collection<int, int>  $boxIds
     */
    private function checkDate(string $date, Collection $hiveIds, Collection $boxIds): void
    {
        $rows = BoxPlacement::whereIn('hive_id', $hiveIds)->orWhereIn('box_id', $boxIds)->get();
        $last = $rows->flatMap(fn (BoxPlacement $p) => [$p->from_date->toDateString(), $p->to_date?->toDateString()])->max();

        if ($last !== null && $date < $last) {
            $this->fail('Zpětně jde zapsat jen od poslední změny, ta je z '.date('j. n. Y', (int) strtotime($last)).'.');
        }
    }

    /**
     * @param  list<array{hive_id: int, boxes: list<array{id: int, orientation: string|null, frames: int|null, excluder: bool}>}>  $stacks
     * @param  Collection<int, Box>  $boxes
     */
    private function checkFootprint(array $stacks, Collection $boxes): void
    {
        $sizes = FrameCatalog::all();

        foreach ($stacks as $stack) {
            $footprints = collect($stack['boxes'])->map(fn (array $b) => $sizes->get($boxes->get($b['id'])->frame_size ?? '')['footprint'] ?? null)->unique();

            if ($footprints->count() > 1) {
                $this->fail('Na sebe jdou dát jen nástavky stejného půdorysu.');
            }
        }
    }

    /**
     * @param  Collection<int, int>  $hiveIds
     * @return array<int, array<int, BoxPlacement>> úl => [nástavek => umístění] odspodu
     */
    private function stacks(Collection $hiveIds): array
    {
        $rows = BoxPlacement::whereNull('to_date')->whereIn('hive_id', $hiveIds)->orderBy('position')->get();
        $stacks = [];

        foreach ($rows as $row) {
            $stacks[$row->hive_id][$row->box_id] = $row;
        }

        return $stacks;
    }

    /**
     * @param  Collection<int, int>  $hiveIds
     * @param  array<int, array<int, BoxPlacement>>  $before
     * @param  array<int, array<int, BoxPlacement>>  $after
     * @param  Collection<int, Box>  $boxes
     */
    private function log(Collection $hiveIds, array $before, array $after, Collection $boxes, string $date, ?Authenticatable $user): int
    {
        $sizes = FrameCatalog::all();
        $code = fn (int $id) => $boxes->get($id)->code ?? "#{$id}";
        $name = fn (int $id) => ($box = $boxes->get($id))
            ? $box->code.' ('.($sizes->get($box->frame_size)['dimensions'] ?? $box->frame_size).')'
            : "#{$id}";
        $orientation = fn (?string $o) => match ($o) {
            'warm' => 'teplá stavba',
            'cold' => 'studená stavba',
            default => 'orientace neurčena',
        };
        $changed = 0;

        foreach (Hive::whereKey($hiveIds)->get() as $hive) {
            $old = $before[$hive->id] ?? [];
            $new = $after[$hive->id] ?? [];
            $parts = [];

            foreach (array_keys($new) as $level => $id) {
                if (! array_key_exists($id, $old)) {
                    $parts[] = 'přidán '.$name($id).' jako '.($level + 1).'. odspodu, '.$orientation($new[$id]->orientation).', rámků: '.$new[$id]->frames;

                    continue;
                }

                if ($old[$id]->orientation !== $new[$id]->orientation) {
                    $parts[] = $name($id).' otočen: '.$orientation($new[$id]->orientation);
                }

                if ($old[$id]->frames !== $new[$id]->frames) {
                    $parts[] = $name($id).': rámků '.$old[$id]->frames.' → '.$new[$id]->frames;
                }
            }

            foreach (array_keys(array_diff_key($old, $new)) as $id) {
                $parts[] = 'odebrán '.$name($id);
            }

            foreach ($old + $new as $id => $row) {
                $had = isset($old[$id]) && $old[$id]->excluder_above;
                $has = isset($new[$id]) && $new[$id]->excluder_above;

                if ($had !== $has) {
                    $parts[] = 'mřížka nad '.$code($id).($has ? ' vložena' : ' odebrána');
                }
            }

            $kept = fn (array $stack, array $other) => array_values(array_intersect(array_keys($stack), array_keys($other)));

            if ($kept($old, $new) !== $kept($new, $old)) {
                $parts[] = 'nové pořadí odspodu: '.implode(', ', array_map($name, array_keys($new)));
            }

            if ($parts === []) {
                continue;
            }

            Intervention::create([
                'hive_id' => $hive->id,
                'location_id' => $hive->locationOn($date),
                'type' => InterventionType::Boxes,
                'occurred_on' => $date,
                'data' => ['changes' => implode('; ', $parts)],
                'created_by' => $user?->getAuthIdentifier(),
            ]);
            $changed++;
        }

        return $changed;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['boxes' => $message]);
    }
}
