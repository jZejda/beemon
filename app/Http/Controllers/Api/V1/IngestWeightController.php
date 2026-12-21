<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\WeightReading;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IngestWeightController extends Controller
{
    /**
     * Odeslat měření váhy
     *
     * Včelařství a úl se určí z API klíče zařízení. Opakované odeslání stejného měření
     * (se stejným `measured_at`) je bezpečné, hodnoty se jen přepíšou.
     */
    #[Response(201, 'Měření uloženo.', type: 'array{id: int, measured_at: string}', examples: [['id' => 1, 'measured_at' => '2026-12-19T10:00:00+00:00']])]
    #[Response(200, 'Měření se stejným `measured_at` už existovalo, hodnoty se přepsaly.', type: 'array{id: int, measured_at: string}', examples: [['id' => 1, 'measured_at' => '2026-12-19T10:00:00+00:00']])]
    #[Response(401, 'Chybný, vypnutý nebo chybějící API klíč.', type: 'array{message: string}', examples: [['message' => 'Neplatný API klíč.']])]
    #[Response(429, 'Moc požadavků (limit 120 za minutu na klíč).', type: 'array{message: string}', examples: [['message' => 'Too Many Attempts.']])]
    public function __invoke(Request $request): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');

        $data = $request->validate([
            /**
             * Váha v gramech.
             *
             * @example 41250
             */
            'weight_g' => ['required', 'numeric', 'min:0', 'max:500000'],
            /**
             * Čas měření (ISO 8601), nejvýš 5 minut v budoucnosti. Bez něj se použije čas příjmu.
             *
             * @example 2026-12-19T10:00:00Z
             */
            'measured_at' => ['nullable', 'date', 'before_or_equal:+5 minutes'],
            /**
             * Teplota ve °C.
             *
             * @example 14.2
             */
            'temperature_c' => ['nullable', 'numeric', 'between:-60,100'],
            /**
             * Napětí baterie ve voltech.
             *
             * @example 3.8
             */
            'battery_v' => ['nullable', 'numeric', 'between:0,30'],
        ]);

        $measuredAt = isset($data['measured_at']) ? now()->parse($data['measured_at'])->utc() : now();

        $reading = WeightReading::firstOrNew(
            ['device_id' => $device->id, 'measured_at' => $measuredAt->startOfSecond()],
        );

        // Úl se zapíše jen novému měření: opakované odeslání po přesunu váhy nesmí přepsat historii.
        $reading->hive_id ??= $device->hive_id;
        $reading->fill([
            'weight_g' => (int) round((float) $data['weight_g']),
            'temperature_c' => $data['temperature_c'] ?? null,
            'battery_v' => $data['battery_v'] ?? null,
        ])->save();

        $device->forceFill(['last_seen_at' => now(), 'silent_notified_at' => null])->save();

        return response()->json([
            'id' => $reading->id,
            'measured_at' => $reading->measured_at->toIso8601String(),
        ], $reading->wasRecentlyCreated ? 201 : 200);
    }
}
