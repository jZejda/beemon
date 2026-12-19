<?php

namespace Tests\Feature\Weight;

use App\Actions\Tenants\CreateTenant;
use App\Actions\Tenants\InviteMember;
use App\Enums\TenantRole;
use App\Models\Device;
use App\Models\Harvest;
use App\Models\Hive;
use App\Models\Location;
use App\Models\Tenant;
use App\Models\Treatment;
use App\Models\User;
use App\Models\WeightReading;
use App\Support\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SeasonOverviewTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private Hive $hive;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->tenant = app(CreateTenant::class)->handle('Včelín', 'owner@example.com');
        app(TenantManager::class)->set($this->tenant);

        $location = Location::create(['name' => 'Zahrada']);
        $this->hive = Hive::create(['name' => 'Úl 1', 'location_id' => $location->id]);
        $device = new Device(['name' => 'Váha', 'hive_id' => $this->hive->id, 'active' => true]);
        $device->issueKey();
        $device->save();

        foreach ([['2024-12-31 12:00', 30000], ['2025-01-10 12:00', 40000], ['2025-06-15 12:00', 52000], ['2025-12-20 12:00', 44000]] as [$at, $g]) {
            WeightReading::create(['hive_id' => $this->hive->id, 'device_id' => $device->id, 'measured_at' => $at, 'weight_g' => $g]);
        }

        Harvest::create(['location_id' => $location->id, 'harvested_on' => '2025-06-20', 'amount_kg' => 30]);
        Harvest::create(['location_id' => $location->id, 'hive_id' => $this->hive->id, 'harvested_on' => '2025-07-05', 'amount_kg' => 12.5]);
        Harvest::create(['location_id' => $location->id, 'harvested_on' => '2024-08-01', 'amount_kg' => 20]);
        Treatment::create(['location_id' => $location->id, 'treated_on' => '2025-09-01', 'product' => 'Kyselina mravenčí']);

        app(TenantManager::class)->set(null);
        $this->actingAs(User::where('email', 'owner@example.com')->firstOrFail())->withSession(['tenant_id' => $this->tenant->id]);
    }

    public function test_season_summarises_the_selected_year(): void
    {
        $this->get(route('season.index', ['year' => 2025]))
            ->assertOk()
            ->assertInertia(fn ($p) => $p
                ->where('year', 2025)
                ->where('totals.honey_kg', 42.5)
                ->where('totals.harvests', 2)
                ->where('totals.treatments', 1)
                ->where('totals.honey_per_hive_kg', 42.5)
                ->where('months.5.honey_kg', 30)   // červen
                ->where('months.6.honey_kg', 12.5) // červenec
                ->where('months.0.honey_kg', 0)
                ->has('months', 12)
                ->where('locations.0.honey_kg', 42.5)
                ->where('locations.0.treatments', 1)
                ->where('hives.0.start_g', 40000)   // 31. 12. 2024 patří do minulého roku
                ->where('hives.0.peak_g', 52000)
                ->where('hives.0.end_g', 44000)
                ->where('hives.0.peak_gain_g', 12000)
                ->where('hives.0.net_g', 4000)
                ->where('hives.0.honey_kg', 12.5)
                ->where('years', [
                    ['year' => 2025, 'honey_kg' => 42.5, 'harvests' => 2],
                    ['year' => 2024, 'honey_kg' => 20, 'harvests' => 1],
                ])
                ->where('availableYears', fn ($y) => collect($y)->contains(2024) && collect($y)->contains(2025) && $y[0] === now()->year));
    }

    public function test_default_and_invalid_year_fall_back_to_current_year(): void
    {
        $this->get(route('season.index'))->assertInertia(fn ($p) => $p->where('year', now()->year)->where('totals.honey_kg', 0));
        $this->get(route('season.index', ['year' => 1999]))->assertInertia(fn ($p) => $p->where('year', now()->year));
    }

    public function test_hive_without_readings_in_the_year_has_empty_weights(): void
    {
        $this->get(route('season.index', ['year' => 2023]))->assertOk();
        $this->get(route('season.index', ['year' => now()->year]))
            ->assertInertia(fn ($p) => $p->where('hives.0.start_g', null)->where('hives.0.peak_gain_g', null)->where('hives.0.honey_kg', 0));
    }

    public function test_viewer_can_see_and_other_tenant_sees_nothing(): void
    {
        $viewer = app(InviteMember::class)->handle($this->tenant, 'viewer@example.com', TenantRole::Viewer);
        $this->app['auth']->forgetGuards();
        $this->actingAs(User::findOrFail($viewer->id))->withSession(['tenant_id' => $this->tenant->id])
            ->get(route('season.index', ['year' => 2025]))->assertOk();

        $this->app['auth']->forgetGuards();
        $other = app(CreateTenant::class)->handle('Cizí', 'cizi@example.com');
        $this->actingAs(User::where('email', 'cizi@example.com')->firstOrFail())->withSession(['tenant_id' => $other->id])
            ->get(route('season.index', ['year' => 2025]))
            ->assertInertia(fn ($p) => $p->where('totals.honey_kg', 0)->has('hives', 0)->where('years', []));
    }
}
