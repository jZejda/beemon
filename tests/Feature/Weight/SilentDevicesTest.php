<?php

namespace Tests\Feature\Weight;

use App\Actions\Tenants\CreateTenant;
use App\Actions\Tenants\InviteMember;
use App\Enums\TenantRole;
use App\Models\Device;
use App\Models\Hive;
use App\Models\Location;
use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\DevicesSilent;
use App\Support\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SilentDevicesTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<int, string> */
    private array $keys = [];

    /** @return array{Tenant, User, User, Hive} */
    private function tenant(): array
    {
        Notification::fake();
        $tenant = app(CreateTenant::class)->handle('Včelín', 'owner@example.com');
        $owner = User::where('email', 'owner@example.com')->firstOrFail();
        $viewer = app(InviteMember::class)->handle($tenant, 'viewer@example.com', TenantRole::Viewer);

        app(TenantManager::class)->set($tenant);
        $hive = Hive::create(['name' => 'Úl 1', 'location_id' => Location::create(['name' => 'Zahrada'])->id]);
        app(TenantManager::class)->set(null);

        return [$tenant, $owner, $viewer, $hive];
    }

    private function device(Tenant $tenant, Hive $hive, array $attrs = []): Device
    {
        app(TenantManager::class)->set($tenant);
        $device = new Device(['name' => 'Váha', 'hive_id' => $hive->id, 'active' => true]);
        $key = $device->issueKey();
        $device->forceFill($attrs)->save();
        app(TenantManager::class)->set(null);
        $this->keys[$device->id] = $key;

        return $device;
    }

    public function test_silent_device_notifies_managers_once_per_outage(): void
    {
        [$tenant, $owner, $viewer, $hive] = $this->tenant();
        $device = $this->device($tenant, $hive, ['last_seen_at' => now()->subHours(5)]);

        $this->artisan('beemon:check-devices')->assertSuccessful();

        Notification::assertSentTo($owner, DevicesSilent::class);
        Notification::assertNotSentTo($viewer, DevicesSilent::class);
        $this->assertNotNull($device->fresh()->silent_notified_at);

        // Podruhé nic, výpadek už byl nahlášen.
        $this->artisan('beemon:check-devices')->assertSuccessful();
        Notification::assertSentToTimes($owner, DevicesSilent::class, 1);
    }

    public function test_new_measurement_rearms_the_alert(): void
    {
        [$tenant, $owner, , $hive] = $this->tenant();
        $device = $this->device($tenant, $hive, ['last_seen_at' => now()->subHours(5)]);
        $this->artisan('beemon:check-devices');

        $this->postJson('/api/v1/ingest/weight', ['weight_g' => 40000], ['X-Api-Key' => $this->keys[$device->id]])->assertCreated();
        $this->assertNull($device->fresh()->silent_notified_at);

        $device->forceFill(['last_seen_at' => now()->subHours(4)])->save();
        $this->artisan('beemon:check-devices');
        Notification::assertSentToTimes($owner, DevicesSilent::class, 2);
    }

    public function test_healthy_inactive_and_fresh_devices_are_ignored(): void
    {
        [$tenant, $owner, , $hive] = $this->tenant();
        $this->device($tenant, $hive, ['last_seen_at' => now()->subHour()]);
        $this->device($tenant, $hive, ['last_seen_at' => now()->subDays(2), 'active' => false]);
        $this->device($tenant, $hive); // nová, ještě nic neposlala

        $this->artisan('beemon:check-devices')->assertSuccessful();

        Notification::assertNotSentTo($owner, DevicesSilent::class);
        $this->assertSame(0, Device::withoutGlobalScope(TenantScope::class)->silent()->count());
    }

    public function test_device_that_never_reported_becomes_silent_after_threshold(): void
    {
        [$tenant, $owner, , $hive] = $this->tenant();
        $this->device($tenant, $hive, ['created_at' => now()->subHours(6)]);

        $this->artisan('beemon:check-devices');

        Notification::assertSentTo($owner, DevicesSilent::class);
    }

    public function test_registration_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', ['name' => 'X', 'email' => 'x@example.com', 'password' => 'password', 'password_confirmation' => 'password'])
            ->assertNotFound();
        $this->assertSame(0, User::where('email', 'x@example.com')->count());
    }
}
