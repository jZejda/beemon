<?php

namespace App\Enums;

/**
 * Druhy zásahů v deníku a jejich pole. Jediné místo, ze kterého vychází validace, formulář i MCP.
 * Ošetření se ukládá do vlastní evidence (treatments), tady má jen formulář.
 */
enum InterventionType: string
{
    case Inspection = 'inspection';
    case Feeding = 'feeding';
    case Treatment = 'treatment';
    case Monitoring = 'monitoring';
    case Queen = 'queen';
    case Boxes = 'boxes';
    case Frames = 'frames';
    case Split = 'split';
    case Merge = 'merge';
    case Move = 'move';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Inspection => 'Prohlídka',
            self::Feeding => 'Krmení',
            self::Treatment => 'Ošetření',
            self::Monitoring => 'Spad roztočů',
            self::Queen => 'Matka',
            self::Boxes => 'Nástavky',
            self::Frames => 'Přesun rámků',
            self::Split => 'Oddělek',
            self::Merge => 'Spojení včelstev',
            self::Move => 'Přesun na stanoviště',
            self::Other => 'Jiný zásah',
        };
    }

    /** Druhé včelstvo: 'required', 'optional', nebo žádné. */
    public function relatedHive(): ?string
    {
        return match ($this) {
            self::Frames, self::Merge => 'required',
            self::Split => 'optional',
            default => null,
        };
    }

    /** @return list<array{name: string, label: string, type: 'text'|'number'|'select'|'boolean', required: bool, options: list<string>}> */
    public function fields(): array
    {
        return match ($this) {
            self::Inspection => [
                self::field('strength_frames', 'Obsednuté rámky', 'number'),
                self::field('brood_frames', 'Plodové rámky', 'number'),
                self::field('stores_kg', 'Zásoby (kg)', 'number'),
                self::field('queen_seen', 'Viděna matka', 'boolean'),
                self::field('queen_cells', 'Matečníky', 'boolean'),
            ],
            self::Feeding => [
                self::field('feed', 'Krmivo', 'select', true, ['Cukerný roztok', 'Invert', 'Těsto', 'Jiné']),
                self::field('amount', 'Množství', 'number', true),
                self::field('unit', 'Jednotka', 'select', true, ['l', 'kg']),
                self::field('ratio', 'Poměr', 'text'),
            ],
            self::Treatment => [
                self::field('product', 'Přípravek', 'text', true),
                self::field('dose', 'Dávka', 'text'),
                self::field('batch', 'Šarže', 'text'),
                self::field('supplier', 'Dodavatel', 'text'),
                self::field('withdrawal_days', 'Ochranná lhůta (dny)', 'number'),
            ],
            self::Monitoring => [
                self::field('mites', 'Počet roztočů', 'number', true),
                self::field('days', 'Za kolik dní', 'number'),
            ],
            self::Queen => [
                self::field('action', 'Co se dělo', 'select', true, ['Výměna', 'Přidání', 'Značení']),
                self::field('queen_year', 'Ročník matky', 'number'),
                self::field('origin', 'Původ', 'text'),
                self::field('mark_color', 'Barva značky', 'select', false, ['bílá', 'žlutá', 'červená', 'zelená', 'modrá']),
            ],
            self::Boxes => [
                self::field('action', 'Co se dělo', 'select', true, ['Přidání', 'Odebrání', 'Prohození']),
                self::field('count', 'Počet nástavků', 'number'),
            ],
            self::Frames => [
                self::field('count', 'Počet rámků', 'number', true),
                self::field('content', 'Obsah', 'select', false, ['plod', 'med', 'pyl', 'souš', 'mezistěny', 'smíšené']),
                self::field('with_bees', 'Se včelami', 'boolean'),
            ],
            self::Split => [self::field('frames', 'Počet rámků', 'number')],
            self::Merge, self::Move, self::Other => [],
        };
    }

    /** @return array<string, list<string>> validační pravidla polí pod klíčem data.* */
    public function rules(): array
    {
        $rules = [];

        foreach ($this->fields() as $field) {
            $rules['data.'.$field['name']] = [
                $field['required'] ? 'required' : 'nullable',
                ...match ($field['type']) {
                    'number' => ['numeric', 'min:0', 'max:100000'],
                    'boolean' => ['boolean'],
                    'select' => ['in:'.implode(',', $field['options'])],
                    'text' => ['string', 'max:255'],
                },
            ];
        }

        return $rules;
    }

    /**
     * Čitelné shrnutí uložených údajů pro časovou osu.
     *
     * @param  array<string, mixed>  $data
     */
    public function summary(array $data): string
    {
        // Záznam vytvořený z uspořádání nástavků už má hotový popis.
        if ($this === self::Boxes && is_string($data['changes'] ?? null)) {
            return $data['changes'];
        }

        $parts = [];

        foreach ($this->fields() as $field) {
            $value = $data[$field['name']] ?? null;

            if ($value === null || $value === '' || $field['name'] === 'unit') {
                continue;
            }

            if ($field['type'] === 'boolean') {
                if (filter_var($value, FILTER_VALIDATE_BOOL)) {
                    $parts[] = mb_strtolower($field['label']);
                }

                continue;
            }

            $unit = $field['name'] === 'amount' ? ' '.($data['unit'] ?? '') : '';
            $parts[] = $field['label'].': '.$value.$unit;
        }

        return implode(', ', $parts);
    }

    /**
     * @param  'text'|'number'|'select'|'boolean'  $type
     * @param  list<string>  $options
     * @return array{name: string, label: string, type: 'text'|'number'|'select'|'boolean', required: bool, options: list<string>}
     */
    private static function field(string $name, string $label, string $type, bool $required = false, array $options = []): array
    {
        return compact('name', 'label', 'type', 'required', 'options');
    }
}
