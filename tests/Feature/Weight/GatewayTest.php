<?php

namespace Tests\Feature\Weight;

use App\Actions\Tenants\CreateTenant;
use App\Actions\Tenants\InviteMember;
use App\Enums\TenantRole;
use App\Models\Device;
use App\Models\EnvironmentReading;
use App\Models\Gateway;
use App\Models\Hive;
use App\Models\Location;
use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Models\User;
use App\Models\WeightReading;
use App\Notifications\DevicesSilent;
use App\Support\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class GatewayTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private User $owner;

    private Location $location;

    private Hive $hive;

    private Hive $second;

    private Hive $elsewhere;

    private Gateway $gateway;

    private string $key;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->tenant = app(CreateTenant::class)->handle('Včelín', 'vlastnik@example.com');
        $this->owner = User::where('email', 'vlastnik@example.com')->firstOrFail();

        app(TenantManager::class)->set($this->tenant);
        $this->location = Location::create(['name' => 'Zahrada']);
        $other = Location::create(['name' => 'Les']);
        $this->hive = Hive::create(['name' => 'Úl 1', 'location_id' => $this->location->id]);
        $this->second = Hive::create(['name' => 'Úl 2', 'location_id' => $this->location->id]);
        $this->elsewhere = Hive::create(['name' => 'Úl 3', 'location_id' => $other->id]);
        $this->gateway = new Gateway(['name' => 'Brána A', 'location_id' => $this->location->id, 'active' => true]);
        $this->key = $this->gateway->issueKey();
        $this->gateway->save();
        app(TenantManager::class)->set(null);
    }

    public function test_owner_creates_gateway_and_assigns_channel(): void
    {
        $this->asMember()->post(route('gateways.store'), ['name' => 'Brána B', 'location_id' => $this->location->id])
            ->assertRedirect()
            ->assertSessionHas('new_key', fn (array $v) => str_starts_with($v['key'], 'bmg_'));

        $this->channel('1', $this->hive)->assertSessionHasNoErrors();
        $this->channel('1', $this->second)->assertSessionHasErrors('channel');
        $this->channel('2', $this->elsewhere)->assertSessionHasErrors('hive_id');
    }

    public function test_weights_land_in_hives_by_channel_and_environment_on_location(): void
    {
        $this->channel('1', $this->hive);
        $this->channel('2', $this->second);

        $payload = [
            'measured_at' => now()->subMinute()->toIso8601String(),
            'battery_v' => 3.9,
            'environment' => ['temperature_c' => 14.2, 'humidity_pct' => 68],
            // Číselný kanál z Arduina musí projít stejně jako textový.
            'readings' => [['channel' => 1, 'weight_g' => 41250], ['channel' => '2', 'weight_g' => 38900]],
        ];

        $this->send($payload)->assertCreated()->assertJsonPath('stored', ['1', '2']);
        $this->send($payload)->assertOk();

        $this->assertSame(
            [$this->hive->id => 41250, $this->second->id => 38900],
            WeightReading::withoutGlobalScope(TenantScope::class)->pluck('weight_g', 'hive_id')->all(),
        );
        $environment = EnvironmentReading::withoutGlobalScope(TenantScope::class)->get();
        $this->assertCount(1, $environment);
        $this->assertSame($this->location->id, $environment[0]->location_id);
        $this->assertSame('68.00', $environment[0]->humidity_pct);
    }

    public function test_bad_values_and_unknown_channels_do_not_block_the_rest(): void
    {
        $this->channel('1', $this->hive);
        $this->channel('2', $this->second);

        $this->send([
            'environment' => ['temperature_c' => -999, 'humidity_pct' => 50],
            'readings' => [
                ['channel' => '1', 'weight_g' => 40000],
                ['channel' => '2', 'weight_g' => -5000],
                ['channel' => '7', 'weight_g' => 100],
            ],
        ])->assertCreated()
            ->assertJsonPath('stored', ['1'])
            ->assertJsonPath('rejected', ['2', 'environment.temperature_c'])
            ->assertJsonPath('unknown_channels', ['7']);

        $gateway = $this->freshGateway();
        $this->assertArrayHasKey('7', $gateway->unknown_channels ?? []);

        $this->channel('7', $this->second);
        $this->assertNull($this->freshGateway()->unknown_channels);
    }

    public function test_wrong_disabled_or_scale_key_is_rejected(): void
    {
        $this->postJson('/api/v1/ingest/weights', ['readings' => []], ['X-Api-Key' => 'bmg_nesmysl'])->assertUnauthorized();
        // Klíč brány neplatí na endpointu samostatné váhy.
        $this->postJson('/api/v1/ingest/weight', ['weight_g' => 1], ['X-Api-Key' => $this->key])->assertUnauthorized();

        $this->asMember()->patch(route('gateways.update', $this->gateway->id), ['active' => false]);
        $this->send(['environment' => ['temperature_c' => 1]])->assertUnauthorized();
    }

    public function test_scale_on_gateway_moves_only_within_location_and_has_no_key(): void
    {
        $this->channel('1', $this->hive);
        $device = Device::withoutGlobalScope(TenantScope::class)->firstOrFail();

        $this->asMember()->post(route('devices.move', $device->id), ['hive_id' => $this->elsewhere->id])->assertSessionHasErrors('hive_id');
        $this->asMember()->post(route('devices.move', $device->id), ['hive_id' => $this->second->id])->assertSessionHasNoErrors();
        $this->asMember()->post(route('devices.regenerate', $device->id))->assertNotFound();
    }

    public function test_history_stays_on_location_when_gateway_moves(): void
    {
        $this->send(['measured_at' => now()->subHour()->toIso8601String(), 'environment' => ['temperature_c' => 10]]);
        $this->asMember()->patch(route('gateways.update', $this->gateway->id), ['location_id' => $this->elsewhere->location_id]);
        $this->send(['environment' => ['temperature_c' => 20]]);

        $this->assertSame(
            [$this->location->id, $this->elsewhere->location_id],
            EnvironmentReading::withoutGlobalScope(TenantScope::class)->orderBy('measured_at')->pluck('location_id')->all(),
        );
    }

    public function test_pages_show_environment_and_gateway_with_scales_cannot_be_deleted(): void
    {
        $this->channel('1', $this->hive);
        $this->send(['environment' => ['temperature_c' => 14, 'humidity_pct' => 60], 'readings' => [['channel' => '1', 'weight_g' => 40000]]]);

        $this->asMember()->get(route('gateways.index'))->assertOk();
        $this->asMember()->get(route('gateways.show', $this->gateway->id))->assertOk()
            ->assertInertia(fn ($page) => $page->where('channels.0.weight_g', 40000)->has('environment', 1));
        $this->asMember()->get(route('hives.show', $this->hive->id))->assertOk()
            ->assertInertia(fn ($page) => $page->has('environment', 1)->where('devices.0.gateway.name', 'Brána A'));
        $this->asMember()->get(route('locations.index'))->assertOk();

        $this->asMember()->delete(route('gateways.destroy', $this->gateway->id))->assertSessionHasErrors('gateway');
    }

    public function test_beekeeper_sees_but_cannot_manage_and_other_tenant_sees_nothing(): void
    {
        $member = app(InviteMember::class)->handle($this->tenant, 'clen@example.com', TenantRole::Beekeeper);
        $this->actingAs(User::findOrFail($member->id))->withSession(['tenant_id' => $this->tenant->id]);
        $this->get(route('gateways.show', $this->gateway->id))->assertOk();
        $this->post(route('gateways.store'), ['name' => 'X', 'location_id' => $this->location->id])->assertForbidden();

        $this->app['auth']->forgetGuards();
        app(TenantManager::class)->set(null);
        $other = app(CreateTenant::class)->handle('Cizí', 'cizi@example.com');
        $this->actingAs(User::where('email', 'cizi@example.com')->firstOrFail())->withSession(['tenant_id' => $other->id]);
        $this->get(route('gateways.show', $this->gateway->id))->assertNotFound();
    }

    public function test_silent_gateway_and_its_scales_are_reported_but_not_when_disabled(): void
    {
        $this->channel('1', $this->hive);
        $this->travel(5)->hours();

        $this->gateway->forceFill(['active' => false])->save();
        $this->artisan('beemon:check-devices')->assertSuccessful();
        Notification::assertNotSentTo($this->owner, DevicesSilent::class);

        $this->gateway->forceFill(['active' => true])->save();
        $this->artisan('beemon:check-devices')->assertSuccessful();
        Notification::assertSentToTimes($this->owner, DevicesSilent::class, 1);
        $this->assertNotNull($this->freshGateway()->silent_notified_at);
    }

    private function asMember(): static
    {
        app(TenantManager::class)->set(null);

        return $this->actingAs($this->owner)->withSession(['tenant_id' => $this->tenant->id]);
    }

    private function channel(string $channel, Hive $hive): TestResponse
    {
        return $this->asMember()->post(route('gateways.channels.store', $this->gateway->id), ['channel' => $channel, 'hive_id' => $hive->id]);
    }

    /** @param array<string, mixed> $data */
    private function send(array $data): TestResponse
    {
        app(TenantManager::class)->set(null);

        return $this->postJson('/api/v1/ingest/weights', $data, ['X-Api-Key' => $this->key]);
    }

    private function freshGateway(): Gateway
    {
        return Gateway::withoutGlobalScope(TenantScope::class)->findOrFail($this->gateway->id);
    }
}
