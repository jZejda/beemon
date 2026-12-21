<?php

namespace App\Actions\Records;

use App\Models\Treatment;
use App\Support\NameResolver;
use App\Support\ResolutionException;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Zapíše ošetření včelstev. Cílem je úl, nebo celé stanoviště.
 */
class RecordTreatment
{
    /** @return array<string, list<string>> */
    public static function rules(): array
    {
        return [
            'location' => ['nullable'],
            'hive' => ['nullable'],
            'product' => ['required', 'string', 'max:255'],
            'batch' => ['nullable', 'string', 'max:100'],
            'dose' => ['nullable', 'string', 'max:100'],
            'supplier' => ['nullable', 'string', 'max:255'],
            'withdrawal_days' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'treated_on' => ['nullable', 'date', 'before_or_equal:tomorrow'],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     * @throws ResolutionException
     */
    public function handle(array $input, ?Authenticatable $user): Treatment
    {
        $data = Validator::make($input, self::rules())->validate();

        $location = filled($data['location'] ?? null) ? NameResolver::location($data['location']) : null;
        $hive = filled($data['hive'] ?? null) ? NameResolver::hive($data['hive'], $location) : null;
        $location ??= $hive?->location;

        if (! $location) {
            throw new ResolutionException('Uveď stanoviště nebo úl, kterého se ošetření týká.');
        }

        return Treatment::create([
            'location_id' => $location->id,
            'hive_id' => $hive?->id,
            'created_by' => $user?->getAuthIdentifier(),
            'treated_on' => $data['treated_on'] ?? today(),
            'product' => $data['product'],
            'batch' => $data['batch'] ?? null,
            'dose' => $data['dose'] ?? null,
            'supplier' => $data['supplier'] ?? null,
            'withdrawal_days' => $data['withdrawal_days'] ?? null,
            'note' => $data['note'] ?? null,
        ]);
    }
}
