<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Ingest\StoreWeightReading;
use App\Http\Controllers\Controller;
use App\Models\EnvironmentReading;
use App\Models\Gateway;
use Carbon\CarbonInterface;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IngestWeightsController extends Controller
{
    private const RANGES = [
        'temperature_c' => [-60, 100],
        'humidity_pct' => [0, 100],
    ];

    /**
     * Odeslat měření z brány
     *
     * Brána se určí z API klíče, váhy podle čísla kanálu, které je v aplikaci přiřazené k úlu.
     * Teplota a vlhkost patří stanovišti. Vadná hodnota neshodí celý požadavek: ostatní se uloží
     * a vadná se vrátí v `rejected`. Kanál bez přiřazeného úlu se neuloží, vrátí se
     * v `unknown_channels` a nabídne se k přiřazení v aplikaci. Opakované odeslání je bezpečné.
     */
    #[Response(201, 'Uložena nová data.', type: 'array{measured_at: string, stored: list<string>, unknown_channels: list<string>, rejected: list<string>}', examples: [['measured_at' => '2026-12-21T10:00:00+00:00', 'stored' => ['1', '2'], 'unknown_channels' => [], 'rejected' => []]])]
    #[Response(200, 'Nic nového: data už existovala, nebo nebylo co uložit.', type: 'array{measured_at: string, stored: list<string>, unknown_channels: list<string>, rejected: list<string>}')]
    #[Response(401, 'Chybný, vypnutý nebo chybějící API klíč brány.', type: 'array{message: string}', examples: [['message' => 'Neplatný API klíč.']])]
    #[Response(429, 'Moc požadavků (limit 120 za minutu na klíč).', type: 'array{message: string}', examples: [['message' => 'Too Many Attempts.']])]
    public function __invoke(Request $request, StoreWeightReading $store): JsonResponse
    {
        /** @var Gateway $gateway */
        $gateway = $request->attributes->get('gateway');

        $data = $request->validate([
            /**
             * Čas měření (ISO 8601), nejvýš 5 minut v budoucnosti. Bez něj se použije čas příjmu.
             *
             * @example 2026-12-21T10:00:00Z
             */
            'measured_at' => ['nullable', 'date', 'before_or_equal:+5 minutes'],
            /**
             * Napětí baterie brány ve voltech (0 až 30).
             *
             * @example 3.9
             */
            'battery_v' => ['nullable', 'numeric'],
            /** Čidlo stanoviště, nepovinné. */
            'environment' => ['nullable', 'array'],
            /**
             * Teplota stanoviště ve °C (-60 až 100).
             *
             * @example 14.2
             */
            'environment.temperature_c' => ['nullable', 'numeric'],
            /**
             * Relativní vlhkost v % (0 až 100).
             *
             * @example 68
             */
            'environment.humidity_pct' => ['nullable', 'numeric'],
            /** Váhy zapojené na bráně. */
            'readings' => ['required_without:environment', 'array', 'max:32'],
            /**
             * Číslo nebo kód kanálu, na kterém je váha zapojená.
             *
             * @example 1
             */
            'readings.*.channel' => ['required', 'regex:/^[A-Za-z0-9_-]{1,20}$/', 'distinct'],
            /**
             * Váha v gramech (0 až 500000), null pokud se ji nepodařilo přečíst.
             *
             * @example 41250
             */
            'readings.*.weight_g' => ['present', 'nullable', 'numeric'],
        ]);

        $measuredAt = (isset($data['measured_at']) ? now()->parse($data['measured_at'])->utc() : now())->startOfSecond();

        $scales = $gateway->devices()->where('active', true)->get()->keyBy('channel');
        // Vypnutá váha není neznámá, jen se její data zahodí.
        $assigned = $gateway->devices()->pluck('channel')->all();

        $stored = $unknown = $rejected = [];
        $new = false;

        foreach ($data['readings'] ?? [] as $item) {
            $channel = (string) $item['channel'];
            $scale = $scales->get($channel);
            $weight = $item['weight_g'];

            if (! in_array($channel, $assigned, true)) {
                $unknown[] = $channel;
            } elseif (! $scale || $weight === null || $weight < 0 || $weight > 500000) {
                $rejected[] = $channel;
            } else {
                $new = $store->handle($scale, $measuredAt, (float) $weight)->wasRecentlyCreated || $new;
                $stored[] = $channel;
            }
        }

        $new = $this->storeEnvironment($gateway, $measuredAt, $data, $rejected) || $new;

        $pending = array_diff_key($gateway->unknown_channels ?? [], array_flip($assigned));
        foreach ($unknown as $channel) {
            $pending[$channel] = now()->toIso8601String();
        }

        $gateway->forceFill([
            'last_seen_at' => now(),
            'silent_notified_at' => null,
            'unknown_channels' => array_slice($pending, -32, preserve_keys: true) ?: null,
        ])->save();

        return response()->json([
            'measured_at' => $measuredAt->toIso8601String(),
            'stored' => $stored,
            'unknown_channels' => $unknown,
            'rejected' => $rejected,
        ], $new ? 201 : 200);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $rejected
     */
    private function storeEnvironment(Gateway $gateway, CarbonInterface $measuredAt, array $data, array &$rejected): bool
    {
        $values = [];

        foreach (self::RANGES as $field => [$min, $max]) {
            $value = $data['environment'][$field] ?? null;

            if ($value !== null && ($value < $min || $value > $max)) {
                $rejected[] = "environment.{$field}";
                $value = null;
            }

            $values[$field] = $value;
        }

        $battery = $data['battery_v'] ?? null;
        $values['battery_v'] = $battery !== null && $battery >= 0 && $battery <= 30 ? $battery : null;

        if (array_filter($values, fn ($v) => $v !== null) === []) {
            return false;
        }

        $reading = EnvironmentReading::firstOrNew(['gateway_id' => $gateway->id, 'measured_at' => $measuredAt]);
        $reading->location_id ??= $gateway->location_id;
        $reading->fill($values)->save();

        return $reading->wasRecentlyCreated;
    }
}
