<?php

namespace Tests\Feature\Records;

use App\Actions\Tenants\CreateTenant;
use App\Actions\Tenants\InviteMember;
use App\Enums\TenantRole;
use App\Models\Harvest;
use App\Models\Hive;
use App\Models\Location;
use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Models\Treatment;
use App\Models\User;
use App\Support\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RecordsApiTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{Tenant, User, string} včelařství, uživatel s rolí a jeho token */
    private function setUpTenant(TenantRole $role = TenantRole::Owner, string $name = 'Včelín'): array
    {
        Notification::fake();
        $tenant = app(CreateTenant::class)->handle($name, 'owner-'.uniqid().'@example.com');
        $user = app(InviteMember::class)->handle($tenant, 'u-'.uniqid().'@example.com', $role);

        app(TenantManager::class)->set($tenant);
        $louka = Location::create(['name' => 'Louka u lesa']);
        Location::create(['name' => 'Zahrada']);
        Hive::create(['name' => 'Úl 1', 'location_id' => $louka->id]);
        Hive::create(['name' => 'Úl 2', 'location_id' => $louka->id]);
        app(TenantManager::class)->set(null);

        $token = $user->createToken('test', ['tenant:'.$tenant->id])->plainTextToken;

        return [$tenant, $user, $token];
    }

    private function api(string $token): static
    {
        // Test sdílí jednu aplikaci mezi požadavky, guard si jinak pamatuje uživatele z předchozího.
        $this->app['auth']->forgetGuards();

        return $this->flushHeaders()->withHeaders(['Authorization' => 'Bearer '.$token, 'Accept' => 'application/json']);
    }

    public function test_token_without_tenant_ability_is_rejected(): void
    {
        [, $user] = $this->setUpTenant();
        $bare = $user->createToken('bare')->plainTextToken;

        $this->getJson('/api/v1/locations')->assertUnauthorized();
        $this->api($bare)->getJson('/api/v1/locations')->assertForbidden();
    }

    public function test_token_for_foreign_tenant_is_rejected(): void
    {
        [, $user] = $this->setUpTenant();
        $other = app(CreateTenant::class)->handle('Cizí', 'cizi@example.com');
        $forged = $user->createToken('forged', ['tenant:'.$other->id])->plainTextToken;

        $this->api($forged)->getJson('/api/v1/locations')->assertForbidden();
    }

    public function test_harvest_is_recorded_by_location_name(): void
    {
        [$tenant, $user, $token] = $this->setUpTenant();

        $this->api($token)->postJson('/api/v1/harvests', [
            'location' => 'louka', 'amount_kg' => 50, 'harvested_on' => '2026-05-20', 'honey_type' => 'květový',
        ])->assertCreated()->assertJsonPath('data.location.name', 'Louka u lesa');

        $harvest = Harvest::withoutGlobalScope(TenantScope::class)->firstOrFail();
        $this->assertSame($tenant->id, $harvest->tenant_id);
        $this->assertSame($user->id, $harvest->created_by);
        $this->assertSame('50.00', $harvest->amount_kg);
        $this->assertSame('2026-05-20', $harvest->harvested_on->toDateString());
    }

    public function test_ambiguous_or_unknown_location_returns_helpful_error(): void
    {
        [, , $token] = $this->setUpTenant();

        $this->api($token)->postJson('/api/v1/harvests', ['location' => 'xyz', 'amount_kg' => 5])
            ->assertUnprocessable()->assertJsonPath('message', fn ($m) => str_contains($m, 'Zahrada') && str_contains($m, 'Louka'));

        $this->api($token)->postJson('/api/v1/harvests', ['location' => 'Louka', 'hive' => 'Úl', 'amount_kg' => 5])
            ->assertUnprocessable()->assertJsonPath('message', fn ($m) => str_contains($m, 'víc'));
    }

    public function test_hive_is_resolved_within_the_location(): void
    {
        [, , $token] = $this->setUpTenant();

        $this->api($token)->postJson('/api/v1/harvests', ['location' => 'Louka', 'hive' => 'Úl 2', 'amount_kg' => 12.5])
            ->assertCreated()->assertJsonPath('data.hive.name', 'Úl 2');
    }

    public function test_invalid_amount_is_rejected(): void
    {
        [, , $token] = $this->setUpTenant();

        $this->api($token)->postJson('/api/v1/harvests', ['location' => 'Louka', 'amount_kg' => -3])->assertUnprocessable();
        $this->api($token)->postJson('/api/v1/harvests', ['location' => 'Louka'])->assertUnprocessable();
    }

    public function test_treatment_for_hive_infers_location_and_requires_a_target(): void
    {
        [, , $token] = $this->setUpTenant();

        $this->api($token)->postJson('/api/v1/treatments', ['hive' => 'Úl 1', 'product' => 'Formidol'])
            ->assertCreated()->assertJsonPath('data.location.name', 'Louka u lesa');

        $this->api($token)->postJson('/api/v1/treatments', ['product' => 'Formidol'])->assertUnprocessable();
        $this->assertSame(1, Treatment::withoutGlobalScope(TenantScope::class)->count());
    }

    public function test_viewer_can_read_but_not_write(): void
    {
        [, , $token] = $this->setUpTenant(TenantRole::Viewer);

        $this->api($token)->getJson('/api/v1/harvests')->assertOk();
        $this->api($token)->postJson('/api/v1/harvests', ['location' => 'Louka', 'amount_kg' => 5])->assertForbidden();
        $this->api($token)->postJson('/api/v1/treatments', ['location' => 'Louka', 'product' => 'x'])->assertForbidden();
    }

    public function test_data_of_other_tenant_is_not_visible_or_usable(): void
    {
        [, , $tokenA] = $this->setUpTenant(TenantRole::Owner, 'A');
        [, , $tokenB] = $this->setUpTenant(TenantRole::Owner, 'B');

        $this->api($tokenA)->postJson('/api/v1/harvests', ['location' => 'Louka', 'amount_kg' => 10])->assertCreated();

        $this->api($tokenB)->getJson('/api/v1/harvests')->assertOk()->assertJsonCount(0, 'data');
        $this->api($tokenA)->getJson('/api/v1/harvests')->assertJsonCount(1, 'data');
    }

    public function test_mcp_records_harvest_over_http(): void
    {
        [, , $token] = $this->setUpTenant();

        $response = $this->api($token)->withHeaders(['Accept' => 'application/json, text/event-stream'])
            ->postJson('/mcp', [
                'jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call',
                'params' => ['name' => 'record_harvest', 'arguments' => ['location' => 'Louka', 'amount_kg' => 50, 'harvested_on' => '2026-05-20']],
            ]);

        $response->assertOk();
        $this->assertStringContainsString('Zapsáno: 50', $response->getContent());
        $this->assertSame(1, Harvest::withoutGlobalScope(TenantScope::class)->count());
    }

    public function test_mcp_requires_a_token_and_reports_resolution_errors(): void
    {
        [, , $token] = $this->setUpTenant();
        $headers = ['Accept' => 'application/json, text/event-stream'];

        $this->withHeaders($headers)->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])->assertUnauthorized();

        $response = $this->api($token)->withHeaders($headers)->postJson('/mcp', [
            'jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/call',
            'params' => ['name' => 'record_harvest', 'arguments' => ['location' => 'neexistuje', 'amount_kg' => 5]],
        ]);

        $this->assertStringContainsString('Nenašel jsem', $response->getContent());
        $this->assertSame(0, Harvest::withoutGlobalScope(TenantScope::class)->count());
    }

    public function test_sync_roles_adds_new_permissions_to_existing_tenants(): void
    {
        [$tenant, $user] = $this->setUpTenant(TenantRole::Beekeeper);
        app(TenantManager::class)->set($tenant);
        $role = Role::findByName('beekeeper');
        $role->revokePermissionTo('harvests.manage');
        app(TenantManager::class)->set(null);

        $this->artisan('beemon:sync-roles')->assertSuccessful();

        app(TenantManager::class)->set($tenant);
        $this->assertTrue(User::find($user->id)->can('harvests.manage'));
    }
}
