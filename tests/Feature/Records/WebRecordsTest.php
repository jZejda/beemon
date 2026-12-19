<?php

namespace Tests\Feature\Records;

use App\Actions\Tenants\CreateTenant;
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
use Tests\TestCase;

class WebRecordsTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{Tenant, User, Location, Hive} */
    private function owner(): array
    {
        Notification::fake();
        $tenant = app(CreateTenant::class)->handle('Včelín', 'owner@example.com');
        app(TenantManager::class)->set($tenant);
        $location = Location::create(['name' => 'Zahrada']);
        $hive = Hive::create(['name' => 'Úl 1', 'location_id' => $location->id]);
        app(TenantManager::class)->set(null);

        $user = User::where('email', 'owner@example.com')->firstOrFail();
        $this->actingAs($user)->withSession(['tenant_id' => $tenant->id]);

        return [$tenant, $user, $location, $hive];
    }

    public function test_harvest_form_records_by_location_and_hive_ids(): void
    {
        [, $user, $location, $hive] = $this->owner();

        $this->post(route('harvests.store'), [
            'location' => (string) $location->id, 'hive' => (string) $hive->id, 'amount_kg' => '12,5',
        ])->assertSessionHasErrors('amount_kg');

        $this->post(route('harvests.store'), [
            'location' => (string) $location->id, 'hive' => (string) $hive->id, 'amount_kg' => '12.5', 'harvested_on' => '2026-06-01',
        ])->assertRedirect();

        $harvest = Harvest::withoutGlobalScope(TenantScope::class)->firstOrFail();
        $this->assertSame($hive->id, $harvest->hive_id);
        $this->assertSame($user->id, $harvest->created_by);

        $this->get(route('harvests.index'))->assertOk()->assertInertia(fn ($p) => $p->has('harvests', 1));
    }

    public function test_treatment_form_and_delete(): void
    {
        [, , $location] = $this->owner();

        $this->post(route('treatments.store'), ['location' => (string) $location->id, 'product' => 'Kyselina mravenčí'])->assertRedirect();
        $this->get(route('treatments.index'))->assertOk()->assertInertia(fn ($p) => $p->has('treatments', 1));

        $id = Treatment::firstOrFail()->id;
        $this->delete(route('treatments.destroy', $id))->assertRedirect();
        $this->assertSame(0, Treatment::count());
    }

    public function test_hive_and_location_can_be_edited(): void
    {
        [, , $location, $hive] = $this->owner();
        app(TenantManager::class)->set(Tenant::find($location->tenant_id));
        $other = Location::create(['name' => 'Louka']);
        app(TenantManager::class)->set(null);

        $this->patch(route('locations.update', $location), ['name' => 'Velká zahrada', 'latitude' => '49.2', 'longitude' => '16.6'])->assertRedirect();
        $this->assertSame('Velká zahrada', $location->fresh()->name);

        $this->patch(route('hives.update', $hive), ['name' => 'Úl A', 'location_id' => $other->id, 'description' => 'silný', 'code' => 'A-1'])->assertRedirect();
        $this->assertSame($other->id, Hive::withoutGlobalScopes()->find($hive->id)->location_id);
    }

    public function test_user_creates_and_revokes_api_token_bound_to_tenant(): void
    {
        [$tenant, $user] = $this->owner();

        $this->post(route('api-tokens.store'), ['name' => 'Claude', 'tenant_id' => $tenant->id])
            ->assertRedirect()->assertSessionHas('new_token');

        $token = $user->tokens()->firstOrFail();
        $this->assertSame(['tenant:'.$tenant->id], $token->abilities);

        $foreign = app(CreateTenant::class)->handle('Cizí', 'cizi@example.com');
        $this->post(route('api-tokens.store'), ['name' => 'X', 'tenant_id' => $foreign->id])->assertForbidden();

        $this->get(route('api-tokens.index'))->assertOk();
        $this->delete(route('api-tokens.destroy', $token->id))->assertRedirect();
        $this->assertSame(0, $user->tokens()->count());
    }
}
