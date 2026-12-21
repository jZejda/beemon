<?php

namespace App\Actions\Records;

use App\Enums\InterventionType;
use App\Enums\TenantPermission;
use App\Models\Hive;
use App\Models\Intervention;
use App\Support\NameResolver;
use App\Support\ResolutionException;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\ValidationException;

/**
 * Zapíše zásah u jednoho či více úlů, nebo u celého stanoviště. Společné pro web, REST API i MCP.
 */
class RecordIntervention
{
    public function __construct(private readonly RecordTreatment $treatments) {}

    /**
     * @param  array<string, mixed>  $input  type, hives[] nebo location, occurred_on, note, data{}, related_hive, to_location
     * @return int počet zapsaných záznamů
     *
     * @throws ValidationException
     * @throws ResolutionException
     */
    public function handle(array $input, ?Authenticatable $user): int
    {
        $type = InterventionType::tryFrom((string) ($input['type'] ?? ''));

        $data = Validator::make($input, [
            'type' => ['required', new Enum(InterventionType::class)],
            'hives' => ['nullable', 'array', 'max:100'],
            'location' => ['nullable'],
            'occurred_on' => ['nullable', 'date', 'before_or_equal:tomorrow'],
            'note' => [$type === InterventionType::Other ? 'required' : 'nullable', 'string', 'max:2000'],
            'related_hive' => [$type?->relatedHive() === 'required' ? 'required' : 'nullable'],
            'to_location' => [$type === InterventionType::Move ? 'required' : 'nullable'],
            'data' => ['nullable', 'array'],
            ...($type?->rules() ?? []),
        ], attributes: collect($type?->fields() ?? [])->mapWithKeys(fn (array $f) => ['data.'.$f['name'] => $f['label']])->all())->validate();

        $type = InterventionType::from($data['type']);
        $date = $data['occurred_on'] ?? today()->toDateString();
        $hives = $this->targets($data);

        if ($type === InterventionType::Treatment) {
            Gate::authorize(TenantPermission::TreatmentsManage->value);

            return $this->recordTreatment($data, $hives, $date, $user);
        }

        $related = $type->relatedHive() && filled($data['related_hive'] ?? null)
            ? NameResolver::hive($data['related_hive'])
            : null;

        if ($related && ($hives->count() !== 1 || $hives->first()?->is($related))) {
            throw new ResolutionException('U zásahu mezi dvěma včelstvy vyber jeden zdrojový úl a jiný cílový.');
        }

        return DB::transaction(function () use ($type, $data, $hives, $date, $related, $user) {
            $common = [
                'type' => $type,
                'occurred_on' => $date,
                'note' => $data['note'] ?? null,
                'data' => array_filter($data['data'] ?? [], fn ($v) => $v !== null && $v !== '') ?: null,
                'related_hive_id' => $related?->id,
                'created_by' => $user?->getAuthIdentifier(),
            ];

            return $type === InterventionType::Move
                ? $this->move($hives, $data['to_location'], $date, $common)
                : $hives->each(fn (Hive $hive) => Intervention::create($common + [
                    'hive_id' => $hive->id,
                    'location_id' => $hive->locationOn($date),
                ]))->count();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return Collection<int, Hive>
     */
    private function targets(array $data): Collection
    {
        $location = filled($data['location'] ?? null) ? NameResolver::location($data['location']) : null;

        $refs = is_array($data['hives'] ?? null) ? $data['hives'] : [];

        $hives = collect($refs)
            ->filter(fn ($v) => filled($v))
            ->map(fn ($v) => NameResolver::hive($v, $location))
            ->unique('id')
            ->values();

        if ($hives->isEmpty() && $location) {
            $hives = $location->hives()->get()->toBase();
        }

        if ($hives->isEmpty()) {
            throw new ResolutionException('Vyber aspoň jeden úl, nebo stanoviště s úly.');
        }

        return $hives;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  Collection<int, Hive>  $hives
     */
    private function recordTreatment(array $data, Collection $hives, string $date, ?Authenticatable $user): int
    {
        $common = [...($data['data'] ?? []), 'treated_on' => $date, 'note' => $data['note'] ?? null];

        // Celé stanoviště bez výčtu úlů je jeden záznam, jinak jeden na úl.
        if (blank($data['hives'] ?? null)) {
            $this->treatments->handle($common + ['location' => $data['location']], $user);

            return 1;
        }

        return DB::transaction(fn () => $hives->each(fn (Hive $hive) => $this->treatments->handle($common + ['hive' => $hive->id], $user))->count());
    }

    /**
     * @param  Collection<int, Hive>  $hives
     * @param  array<string, mixed>  $common
     */
    private function move(Collection $hives, string|int $to, string $date, array $common): int
    {
        $target = NameResolver::location($to);
        $count = 0;

        foreach ($hives as $hive) {
            $from = $hive->locationOn($date);

            if ($from === $target->id) {
                continue;
            }

            Intervention::create($common + ['hive_id' => $hive->id, 'from_location_id' => $from, 'location_id' => $target->id]);
            $count++;

            // Zpětně zapsaný starší přesun nemění, kde úl stojí teď. Bez událostí, ať se nezapíše dvakrát.
            $later = Intervention::where('hive_id', $hive->id)->where('type', InterventionType::Move)->whereDate('occurred_on', '>', $date)->exists();

            if (! $later) {
                Hive::withoutEvents(fn () => $hive->update(['location_id' => $target->id]));
            }
        }

        if ($count === 0) {
            throw new ResolutionException("Vybrané úly už na stanovišti {$target->name} jsou.");
        }

        return $count;
    }
}
