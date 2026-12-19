<?php

namespace Database\Seeders;

use App\Actions\Tenants\CreateTenant;
use App\Models\Device;
use App\Models\Hive;
use App\Models\Location;
use App\Models\Tenant;
use App\Models\User;
use App\Models\WeightReading;
use App\Support\TenantManager;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Pouze pro lokální vývoj: super admin a ukázkové včelařství.
     * Na produkci se super admin zakládá ručně (artisan tinker).
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $admin = User::factory()->create([
            'name' => 'Super Admin',
            'email' => 'admin@beemon.test',
            'password' => 'password',
        ]);
        $admin->is_super_admin = true;
        $admin->save();

        $tenant = app(CreateTenant::class)->handle('Ukázkové včelařství', 'vlastnik@beemon.test', 'Vlastník');
        User::where('email', 'vlastnik@beemon.test')->update(['password' => bcrypt('password')]);

        $this->seedDemoHives($tenant);
    }

    /** Dvě stanoviště, tři úly a 30 dní syntetických vah (úly přibývají, sem tam úbytek po vytočení). */
    private function seedDemoHives(Tenant $tenant): void
    {
        app(TenantManager::class)->set($tenant);

        $zahrada = Location::create(['name' => 'Zahrada', 'latitude' => 49.1951, 'longitude' => 16.6068]);
        $louka = Location::create(['name' => 'Louka u lesa', 'latitude' => 49.2100, 'longitude' => 16.5800]);

        foreach ([['Úl 1', $zahrada, 38000], ['Úl 2', $zahrada, 41000], ['Úl 3', $louka, 36000]] as $i => [$name, $location, $base]) {
            $hive = Hive::create([
                'name' => $name,
                'code' => sprintf('U-%02d', $i + 1),
                'description' => 'Ukázkový úl, silné včelstvo.',
                'location_id' => $location->id,
            ]);
            $device = new Device(['name' => 'Váha '.($i + 1), 'hive_id' => $hive->id, 'active' => true]);
            $key = $device->issueKey();
            $device->last_seen_at = now();
            $device->save();

            if ($i === 0) {
                $this->command?->info("Demo API klíč pro {$hive->name}: {$key}");
            }

            $rows = [];
            for ($m = 30 * 24 * 60; $m >= 0; $m -= 15) {
                $t = now()->subMinutes($m);
                $trend = (30 * 24 * 60 - $m) / 60 * 4 + $i * 20;          // ~ +4 g/h
                $daily = sin(($t->hour + $t->minute / 60 - 6) / 24 * 2 * M_PI) * 150; // denní kolísání
                $rows[] = [
                    'tenant_id' => $tenant->id, 'hive_id' => $hive->id, 'device_id' => $device->id,
                    'measured_at' => $t, 'created_at' => $t,
                    'weight_g' => (int) ($base + $trend + $daily + random_int(-30, 30)),
                    'temperature_c' => round(12 + sin(($t->hour - 9) / 24 * 2 * M_PI) * 6 + random_int(-5, 5) / 10, 2),
                    'battery_v' => 3.9,
                ];
            }
            foreach (array_chunk($rows, 500) as $chunk) {
                WeightReading::insert($chunk);
            }
        }

        app(TenantManager::class)->set(null);
    }
}
