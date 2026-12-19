<?php

namespace App\Actions\Records;

use App\Models\Harvest;
use App\Support\NameResolver;
use App\Support\ResolutionException;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Zapíše vytočený med. Společné pro web, REST API i MCP.
 */
class RecordHarvest
{
    /** @return array<string, list<string>> */
    public static function rules(): array
    {
        return [
            'location' => ['required'],
            'hive' => ['nullable'],
            'amount_kg' => ['required', 'numeric', 'gt:0', 'max:100000'],
            'harvested_on' => ['nullable', 'date', 'before_or_equal:tomorrow'],
            'honey_type' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     * @throws ResolutionException
     */
    public function handle(array $input, ?Authenticatable $user): Harvest
    {
        $data = Validator::make($input, self::rules())->validate();

        $location = NameResolver::location($data['location']);
        $hive = filled($data['hive'] ?? null) ? NameResolver::hive($data['hive'], $location) : null;

        return Harvest::create([
            'location_id' => $location->id,
            'hive_id' => $hive?->id,
            'created_by' => $user?->getAuthIdentifier(),
            'harvested_on' => $data['harvested_on'] ?? today(),
            'amount_kg' => $data['amount_kg'],
            'honey_type' => $data['honey_type'] ?? null,
            'note' => $data['note'] ?? null,
        ]);
    }
}
