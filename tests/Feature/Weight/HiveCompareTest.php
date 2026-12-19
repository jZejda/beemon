<?php

namespace Tests\Feature\Weight;

use App\Actions\Tenants\CreateTenant;
use App\Models\Device;
use App\Models\Hive;
use App\Models\Location;
use App\Models\Tenant;
use App\Models\User;
use App\Models\WeightReading;
use App\Support\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class HiveCompareTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{Tenant, User, array<int, Hive>} */
    private function tenantWithHives(string $email = 'owner@example.com', int $count = 3): array
    {
        Notification::fake();
        $tenant = app(CreateTenant::class)->handle('Včelín '.$email, $email);
        app(TenantManager::class)->set($tenant);

        $location = Location::create(['name' => 'Zahrada']);
        $hives = [];
        foreach (range(1, $count) as $i) {
            $hive = Hive::create(['name' => "Úl $i", 'location_id' => $location->id]);
            $device = new Device(['name' => "Váha $i", 'hive_id' => $hive->id, 'active' => true]);
            $device->issueKey();
            $device->save();
            foreach ([3, 2, 1] as $hoursAgo) {
                WeightReading::create([
                    'hive_id' => $hive->id, 'device_id' => $device->id,
                    'measured_at' => now()->subHours($hoursAgo), 'weight_g' => 40000 * $i + (3 - $hoursAgo) * 100,
                ]);
            }
            $hives[] = $hive;
        }
        app(TenantManager::class)->set(null);

        $user = User::where('email', $email)->firstOrFail();
        $this->actingAs($user)->withSession(['tenant_id' => $tenant->id]);

        return [$tenant, $user, $hives];
    }

    public function test_compares_selected_hives_on_a_shared_time_axis(): void
    {
        [, , $hives] = $this->tenantWithHives();
        $ids = [$hives[0]->id, $hives[2]->id];

        $this->get(route('hives.compare', ['hives' => $ids, 'range' => '24h']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('selected', $ids)
                ->where('range', '24h')
                ->has('hives', 3)
                ->has('rows', fn ($rows) => $rows->each(fn ($row) => $row
                    ->has('t')->has((string) $ids[0])->has((string) $ids[1])->missing((string) $hives[1]->id)
                )->etc())
            );
    }

    public function test_without_selection_the_first_hives_are_used(): void
    {
        [, , $hives] = $this->tenantWithHives();

        $this->get(route('hives.compare'))->assertOk()->assertInertia(fn ($page) => $page
            ->where('selected', collect($hives)->pluck('id')->all())
            ->where('range', '7d'));
    }

    public function test_foreign_and_excess_hives_are_ignored(): void
    {
        [, $user, $hives] = $this->tenantWithHives('a@example.com', 10);
        $this->app['auth']->forgetGuards();
        [, , $foreign] = $this->tenantWithHives('b@example.com', 1);
        $this->actingAs($user)->withSession(['tenant_id' => $hives[0]->tenant_id]);

        $all = collect($hives)->pluck('id')->all();
        $this->get(route('hives.compare', ['hives' => [...$all, $foreign[0]->id]]))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('selected', 8)->where('selected', fn ($sel) => ! collect($sel)->contains($foreign[0]->id)));
    }

    public function test_invalid_range_falls_back_and_unauthenticated_is_redirected(): void
    {
        [, , $hives] = $this->tenantWithHives();
        $this->get(route('hives.compare', ['range' => '999d', 'hives' => [$hives[0]->id]]))
            ->assertOk()->assertInertia(fn ($page) => $page->where('range', '7d'));

        auth()->logout();
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->get(route('hives.compare'))->assertRedirect(route('login'));
    }
}
