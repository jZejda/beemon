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
use App\Models\WeightReading;
use App\Support\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class WeightModuleTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{Tenant, User, Hive, Device, string} */
    private function setUpHive(TenantRole $role = TenantRole::Owner): array
    {
        Notification::fake();
        $tenant = app(CreateTenant::class)->handle('Včelín', 'vlastnik@example.com');
        $user = User::where('email', 'vlastnik@example.com')->firstOrFail();

        if ($role !== TenantRole::Owner) {
            $user = app(InviteMember::class)->handle($tenant, 'clen@example.com', $role);
        }

        app(TenantManager::class)->set($tenant);
        $location = Location::create(['name' => 'Zahrada']);
        $hive = Hive::create(['name' => 'Úl 1', 'location_id' => $location->id]);
        $device = new Device(['name' => 'Váha 1', 'hive_id' => $hive->id, 'active' => true]);
        $key = $device->issueKey();
        $device->save();
        app(TenantManager::class)->set(null);

        return [$tenant, User::findOrFail($user->id), $hive, $device, $key];
    }

    public function test_device_posts_weight_and_it_lands_in_its_hive(): void
    {
        [$tenant, , $hive, $device, $key] = $this->setUpHive();

        $this->postJson('/api/v1/ingest/weight', [
            'weight_g' => 41250.4,
            'measured_at' => '2026-12-19T10:00:00Z',
            'temperature_c' => 12.5,
            'battery_v' => 3.9,
        ], ['X-Api-Key' => $key])->assertCreated();

        $reading = WeightReading::withoutGlobalScope(TenantScope::class)->firstOrFail();
        $this->assertSame($hive->id, $reading->hive_id);
        $this->assertSame($tenant->id, $reading->tenant_id);
        $this->assertSame($device->id, $reading->device_id);
        $this->assertSame(41250, $reading->weight_g);
        $this->assertNotNull($device->fresh()->last_seen_at);
    }

    public function test_repeated_measurement_is_not_duplicated(): void
    {
        [, , , , $key] = $this->setUpHive();
        $payload = ['weight_g' => 40000, 'measured_at' => '2026-12-19T10:00:00Z'];

        $this->postJson('/api/v1/ingest/weight', $payload, ['X-Api-Key' => $key])->assertCreated();
        $this->postJson('/api/v1/ingest/weight', [...$payload, 'weight_g' => 40100], ['X-Api-Key' => $key])->assertOk();

        $this->assertSame(1, WeightReading::withoutGlobalScope(TenantScope::class)->count());
        $this->assertSame(40100, WeightReading::withoutGlobalScope(TenantScope::class)->first()->weight_g);
    }

    public function test_measured_at_defaults_to_now(): void
    {
        [, , , , $key] = $this->setUpHive();

        $this->postJson('/api/v1/ingest/weight', ['weight_g' => 1000], ['X-Api-Key' => $key])->assertCreated();

        $this->assertTrue(WeightReading::withoutGlobalScope(TenantScope::class)->first()->measured_at->diffInSeconds(now()) < 5);
    }

    public function test_missing_wrong_or_disabled_key_is_rejected(): void
    {
        [, , , $device, $key] = $this->setUpHive();

        $this->postJson('/api/v1/ingest/weight', ['weight_g' => 1])->assertUnauthorized();
        $this->postJson('/api/v1/ingest/weight', ['weight_g' => 1], ['X-Api-Key' => 'bmk_nope'])->assertUnauthorized();

        $device->update(['active' => false]);
        $this->postJson('/api/v1/ingest/weight', ['weight_g' => 1], ['X-Api-Key' => $key])->assertUnauthorized();
        $this->assertSame(0, WeightReading::withoutGlobalScope(TenantScope::class)->count());
    }

    public function test_invalid_payload_is_rejected(): void
    {
        [, , , , $key] = $this->setUpHive();

        $this->postJson('/api/v1/ingest/weight', ['weight_g' => -5], ['X-Api-Key' => $key])->assertUnprocessable();
        $this->postJson('/api/v1/ingest/weight', ['weight_g' => 'abc'], ['X-Api-Key' => $key])->assertUnprocessable();
        $this->postJson('/api/v1/ingest/weight', [], ['X-Api-Key' => $key])->assertUnprocessable();
        $this->postJson('/api/v1/ingest/weight', ['weight_g' => 1, 'measured_at' => now()->addDay()->toIso8601String()], ['X-Api-Key' => $key])->assertUnprocessable();
    }

    public function test_key_is_stored_only_as_hash(): void
    {
        [, , , $device, $key] = $this->setUpHive();

        $this->assertNotSame($key, $device->api_key_hash);
        $this->assertSame(hash('sha256', $key), $device->api_key_hash);
        $this->assertStringStartsWith($device->api_key_hint, $key);
    }

    public function test_viewer_sees_hives_but_cannot_manage_or_create_devices(): void
    {
        [, $viewer, $hive] = $this->setUpHive(TenantRole::Viewer);
        $this->actingAs($viewer)->withSession(['tenant_id' => $hive->tenant_id]);

        $this->get(route('hives.index'))->assertOk();
        $this->get(route('hives.show', $hive))->assertOk();
        $this->post(route('hives.store'), ['name' => 'X', 'location_id' => $hive->location_id])->assertForbidden();
        $this->post(route('devices.store', $hive), ['name' => 'Y'])->assertForbidden();
    }

    public function test_beekeeper_manages_hives_but_not_devices(): void
    {
        [, $user, $hive] = $this->setUpHive(TenantRole::Beekeeper);
        $this->actingAs($user)->withSession(['tenant_id' => $hive->tenant_id]);

        $this->post(route('hives.store'), ['name' => 'Úl 2', 'location_id' => $hive->location_id])->assertRedirect();
        $this->post(route('devices.store', $hive), ['name' => 'Y'])->assertForbidden();
    }

    public function test_owner_creates_device_and_sees_key_once(): void
    {
        [, $owner, $hive] = $this->setUpHive();
        $this->actingAs($owner)->withSession(['tenant_id' => $hive->tenant_id]);

        $this->post(route('devices.store', $hive), ['name' => 'Nová váha'])
            ->assertRedirect()
            ->assertSessionHas('new_key', fn ($v) => str_starts_with($v['key'], 'bmk_'));
    }

    public function test_regenerated_key_invalidates_the_old_one(): void
    {
        [, $owner, $hive, $device, $oldKey] = $this->setUpHive();
        $this->actingAs($owner)->withSession(['tenant_id' => $hive->tenant_id]);

        $this->post(route('devices.regenerate', $device));
        $newKey = session('new_key')['key'];

        $this->postJson('/api/v1/ingest/weight', ['weight_g' => 1], ['X-Api-Key' => $oldKey])->assertUnauthorized();
        $this->postJson('/api/v1/ingest/weight', ['weight_g' => 1], ['X-Api-Key' => $newKey])->assertCreated();
    }

    public function test_other_tenant_cannot_see_or_touch_hive_or_device(): void
    {
        [, , $hive, $device] = $this->setUpHive();
        $otherTenant = app(CreateTenant::class)->handle('Cizí', 'cizi@example.com');
        $other = User::where('email', 'cizi@example.com')->firstOrFail();
        $this->actingAs($other)->withSession(['tenant_id' => $otherTenant->id]);

        $this->get(route('hives.show', $hive))->assertNotFound();
        $this->delete(route('devices.destroy', $device))->assertNotFound();
        $this->post(route('hives.store'), ['name' => 'X', 'location_id' => $hive->location_id])->assertSessionHasErrors('location_id');
    }

    public function test_hive_detail_and_dashboard_render_with_data(): void
    {
        [, $owner, $hive, $device] = $this->setUpHive();
        app(TenantManager::class)->set(Tenant::find($hive->tenant_id));
        foreach ([3, 2, 1] as $hoursAgo) {
            WeightReading::create([
                'hive_id' => $hive->id, 'device_id' => $device->id,
                'measured_at' => now()->subHours($hoursAgo), 'weight_g' => 40000 + $hoursAgo * 100,
            ]);
        }
        app(TenantManager::class)->set(null);

        $this->actingAs($owner)->withSession(['tenant_id' => $hive->tenant_id]);

        $this->get(route('hives.show', ['hive' => $hive, 'range' => '24h']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('points', 3));

        $this->get(route('dashboard'))->assertOk()->assertInertia(fn ($page) => $page
            ->where('hives.0.weight_g', 40100)
            ->where('hives.0.change_24h_g', -200));
    }

    public function test_deleting_location_with_hives_is_refused(): void
    {
        [, $owner, $hive] = $this->setUpHive();
        $this->actingAs($owner)->withSession(['tenant_id' => $hive->tenant_id]);

        $this->delete(route('locations.destroy', $hive->location_id))->assertSessionHasErrors('location');
    }
}
