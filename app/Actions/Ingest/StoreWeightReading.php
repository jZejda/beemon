<?php

namespace App\Actions\Ingest;

use App\Models\Device;
use App\Models\WeightReading;
use Carbon\CarbonInterface;

/** Uloží jedno měření váhy, ať přišlo ze samostatného zařízení, nebo z brány. */
class StoreWeightReading
{
    public function handle(Device $device, CarbonInterface $measuredAt, float $weightG, ?float $temperatureC = null, ?float $batteryV = null): WeightReading
    {
        $reading = WeightReading::firstOrNew(['device_id' => $device->id, 'measured_at' => $measuredAt]);

        // Úl se zapíše jen novému měření: opakované odeslání po přesunu váhy nesmí přepsat historii.
        $reading->hive_id ??= $device->hive_id;
        $reading->fill([
            'weight_g' => (int) round($weightG),
            'temperature_c' => $temperatureC,
            'battery_v' => $batteryV,
        ])->save();

        $device->forceFill(['last_seen_at' => now(), 'silent_notified_at' => null])->save();

        return $reading;
    }
}
