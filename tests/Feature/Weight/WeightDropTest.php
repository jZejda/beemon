<?php

namespace Tests\Feature\Weight;

use App\Actions\Tenants\CreateTenant;
use App\Actions\Tenants\InviteMember;
use App\Enums\TenantRole;
use App\Models\Device;
use App\Models\Harvest;
use App\Models\Hive;
use App\Models\Location;
use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Models\User;
use App\Models\WeightAlert;
use App\Models\WeightReading;
use App\Notifications\WeightDropDetected;
use App\Support\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class WeightDropTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $owner;

    private User $viewer;

    private Hive $hive;

    private Device $device;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->tenant = app(CreateTenant::class)->handle('Včelín', 'owner@example.com');
        $this->owner = User::where('email', 'owner@example.com')->firstOrFail();
        $this->viewer = app(InviteMember::class)->handle($this->tenant, 'viewer@example.com', TenantRole::Viewer);

        app(TenantManager::class)->set($this->tenant);
        $this->hive = Hive::create(['name' => 'Úl 1', 'location_id' => Location::create(['name' => 'Zahrada'])->id]);
        $this->device = new Device(['name' => 'Váha', 'hive_id' => $this->hive->id, 'active' => true]);
        $this->device->issueKey();
        $this->device->save();
        app(TenantManager::class)->set(null);
    }

    /**
     * Ustálená váha po dobu `$steadyHours`, pak posledních `$lastMinutes` minut jiná hodnota.
     * Měření po 15 minutách s drobným šumem.
     */
    private function readings(int $steady = 40000, int $last = 40000, int $endedMinutesAgo = 0, int $steadyHours = 3): void
    {
        app(TenantManager::class)->set($this->tenant);
        $end = now()->subMinutes($endedMinutesAgo);

        for ($m = $steadyHours * 60; $m >= 0; $m -= 15) {
            $recent = $m <= 20;
            WeightReading::create([
                'hive_id' => $this->hive->id, 'device_id' => $this->device->id,
                'measured_at' => $end->copy()->subMinutes($m),
                'weight_g' => ($recent ? $last : $steady) + (($m / 15) % 2 === 0 ? 40 : -40),
            ]);
        }

        app(TenantManager::class)->set(null);
    }

    private function check(): void
    {
        $this->artisan('beemon:check-weight-drops')->assertSuccessful();
    }

    public function test_sudden_drop_creates_alert_and_notifies_hive_managers(): void
    {
        $this->readings(steady: 41000, last: 38700);

        $this->check();

        $alert = WeightAlert::withoutGlobalScope(TenantScope::class)->firstOrFail();
        $this->assertSame($this->hive->id, $alert->hive_id);
        $this->assertEqualsWithDelta(2300, $alert->drop_g, 100);
        $this->assertNotNull($alert->notified_at);
        Notification::assertSentTo($this->owner, WeightDropDetected::class);
        Notification::assertNotSentTo($this->viewer, WeightDropDetected::class);
    }

    public function test_normal_daily_fluctuation_does_not_alert(): void
    {
        $this->readings(steady: 41000, last: 40500);

        $this->check();

        $this->assertSame(0, WeightAlert::withoutGlobalScope(TenantScope::class)->count());
        Notification::assertNotSentTo($this->owner, WeightDropDetected::class);
    }

    public function test_same_drop_is_reported_only_once(): void
    {
        $this->readings(steady: 41000, last: 38000);

        $this->check();
        $this->check();

        $this->assertSame(1, WeightAlert::withoutGlobalScope(TenantScope::class)->count());
        Notification::assertSentToTimes($this->owner, WeightDropDetected::class, 1);
    }

    public function test_recorded_harvest_explains_the_drop(): void
    {
        $this->readings(steady: 50000, last: 38000);
        app(TenantManager::class)->set($this->tenant);
        Harvest::create(['location_id' => $this->hive->location_id, 'harvested_on' => today(), 'amount_kg' => 12]);
        app(TenantManager::class)->set(null);

        $this->check();

        $this->assertSame(0, WeightAlert::withoutGlobalScope(TenantScope::class)->count());
    }

    public function test_stale_data_is_left_to_the_silent_device_alert(): void
    {
        $this->readings(steady: 41000, last: 36000, endedMinutesAgo: 300);

        $this->check();

        $this->assertSame(0, WeightAlert::withoutGlobalScope(TenantScope::class)->count());
    }

    public function test_too_little_history_does_not_alert(): void
    {
        app(TenantManager::class)->set($this->tenant);
        WeightReading::create(['hive_id' => $this->hive->id, 'device_id' => $this->device->id, 'measured_at' => now(), 'weight_g' => 1000]);
        app(TenantManager::class)->set(null);

        $this->check();

        $this->assertSame(0, WeightAlert::withoutGlobalScope(TenantScope::class)->count());
    }

    public function test_alert_is_shown_on_the_dashboard_of_its_tenant_only(): void
    {
        $this->readings(steady: 41000, last: 38000);
        $this->check();

        $this->actingAs($this->owner)->withSession(['tenant_id' => $this->tenant->id])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn ($p) => $p->has('alerts', 1)->where('alerts.0.hive', 'Úl 1'));

        $this->app['auth']->forgetGuards();
        $other = app(CreateTenant::class)->handle('Cizí', 'cizi@example.com');
        $this->actingAs(User::where('email', 'cizi@example.com')->firstOrFail())->withSession(['tenant_id' => $other->id])
            ->get(route('dashboard'))->assertInertia(fn ($p) => $p->has('alerts', 0));
    }
}
