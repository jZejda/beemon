<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\WeightReading;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IngestWeightController extends Controller
{
    /**
     * Příjem měření váhy z Arduina. Včelařství a úl se určí z API klíče zařízení.
     */
    public function __invoke(Request $request): JsonResponse
    {
        /** @var Device $device */
        $device = $request->attributes->get('device');

        $data = $request->validate([
            'weight_g' => ['required', 'numeric', 'min:0', 'max:500000'],
            // Zařízení bez hodin čas neposílá, použije se příchod požadavku.
            'measured_at' => ['nullable', 'date', 'before_or_equal:'.now()->addMinutes(5)->toIso8601String()],
            'temperature_c' => ['nullable', 'numeric', 'between:-60,100'],
            'battery_v' => ['nullable', 'numeric', 'between:0,30'],
        ]);

        $measuredAt = isset($data['measured_at']) ? now()->parse($data['measured_at'])->utc() : now();

        $reading = WeightReading::updateOrCreate(
            ['device_id' => $device->id, 'measured_at' => $measuredAt->startOfSecond()],
            [
                'hive_id' => $device->hive_id,
                'weight_g' => (int) round((float) $data['weight_g']),
                'temperature_c' => $data['temperature_c'] ?? null,
                'battery_v' => $data['battery_v'] ?? null,
            ],
        );

        $device->forceFill(['last_seen_at' => now(), 'silent_notified_at' => null])->save();

        return response()->json([
            'id' => $reading->id,
            'measured_at' => $reading->measured_at->toIso8601String(),
        ], $reading->wasRecentlyCreated ? 201 : 200);
    }
}
