<?php

namespace Tests\Feature\Weight;

use App\Actions\Tenants\CreateTenant;
use App\Actions\Tenants\InviteMember;
use App\Enums\TenantRole;
use App\Models\Hive;
use App\Models\Location;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class HiveLabelTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{Tenant, User, Hive} */
    private function tenant(string $email = 'owner@example.com', string $name = 'Včelín'): array
    {
        Notification::fake();
        $tenant = app(CreateTenant::class)->handle($name, $email);
        app(TenantManager::class)->set($tenant);
        $hive = Hive::create(['name' => 'Úl 1', 'location_id' => Location::create(['name' => 'Zahrada'])->id]);
        app(TenantManager::class)->set(null);

        return [$tenant, User::where('email', $email)->firstOrFail(), $hive];
    }

    public function test_new_hive_gets_a_unique_unguessable_token(): void
    {
        [$tenant, , $first] = $this->tenant();
        app(TenantManager::class)->set($tenant);
        $second = Hive::create(['name' => 'Úl 2', 'location_id' => $first->location_id]);

        $this->assertMatchesRegularExpression('/^[a-z0-9]{16}$/', $first->qr_token);
        $this->assertNotSame($first->qr_token, $second->qr_token);
        $this->assertSame(route('hives.scan', $first->qr_token), $first->qrUrl());
    }

    public function test_hive_is_edited_with_code_and_description(): void
    {
        [$tenant, $owner, $hive] = $this->tenant();
        $this->actingAs($owner)->withSession(['tenant_id' => $tenant->id]);

        $this->patch(route('hives.update', $hive), [
            'name' => 'Úl Alfa', 'code' => 'A-12', 'description' => "Matka 2025\nsilné včelstvo", 'location_id' => $hive->location_id,
        ])->assertRedirect();

        $fresh = Hive::withoutGlobalScopes()->find($hive->id);
        $this->assertSame('A-12', $fresh->code);
        $this->assertSame("Matka 2025\nsilné včelstvo", $fresh->description);
        $this->assertSame($hive->qr_token, $fresh->qr_token, 'QR token se při úpravě nesmí měnit, štítek by přestal platit');

        $this->get(route('hives.show', $hive))->assertInertia(fn ($p) => $p
            ->where('hive.code', 'A-12')->where('hive.description', "Matka 2025\nsilné včelstvo")
            ->where('hive.qr_url', $hive->qrUrl()));
    }

    public function test_code_is_unique_within_tenant_but_not_across_tenants(): void
    {
        [$tenant, $owner, $hive] = $this->tenant();
        app(TenantManager::class)->set($tenant);
        Hive::create(['name' => 'Úl 2', 'code' => 'A-1', 'location_id' => $hive->location_id]);
        app(TenantManager::class)->set(null);

        $this->actingAs($owner)->withSession(['tenant_id' => $tenant->id]);
        $payload = ['name' => 'Úl 1', 'location_id' => $hive->location_id];

        $this->patch(route('hives.update', $hive), [...$payload, 'code' => 'A-1'])->assertSessionHasErrors('code');
        $this->patch(route('hives.update', $hive), [...$payload, 'code' => 'B-2'])->assertSessionDoesntHaveErrors();
        // Vlastní označení se může uložit znovu.
        $this->patch(route('hives.update', $hive), [...$payload, 'code' => 'B-2'])->assertSessionDoesntHaveErrors();
        // Prázdné označení smí mít víc úlů.
        $this->patch(route('hives.update', $hive), [...$payload, 'code' => ''])->assertSessionDoesntHaveErrors();

        // Jiné včelařství smí mít stejné označení.
        $this->app['auth']->forgetGuards();
        [$other, $otherOwner, $otherHive] = $this->tenant('jiny@example.com', 'Jiné');
        $this->actingAs($otherOwner)->withSession(['tenant_id' => $other->id])
            ->patch(route('hives.update', $otherHive), ['name' => 'X', 'location_id' => $otherHive->location_id, 'code' => 'A-1'])
            ->assertSessionDoesntHaveErrors();
    }

    public function test_scanning_the_qr_opens_the_hive_and_switches_tenant(): void
    {
        [$tenant, $owner, $hive] = $this->tenant();
        $second = app(CreateTenant::class)->handle('Druhé', 'druhy@example.com');
        app(InviteMember::class)->handle($second, $owner->email, TenantRole::Viewer);

        // Uživatel je právě ve druhém včelařství, sken přepne na to správné.
        $this->actingAs(User::findOrFail($owner->id))->withSession(['tenant_id' => $second->id])
            ->get(route('hives.scan', $hive->qr_token))
            ->assertRedirect(route('hives.show', $hive->id))
            ->assertSessionHas('tenant_id', $tenant->id);
    }

    public function test_scan_is_hidden_from_strangers_unknown_tokens_and_guests(): void
    {
        [, , $hive] = $this->tenant();
        $stranger = app(CreateTenant::class)->handle('Cizí', 'cizi@example.com');

        $this->get(route('hives.scan', $hive->qr_token))->assertRedirect(route('login'));

        $this->actingAs(User::where('email', 'cizi@example.com')->firstOrFail())->withSession(['tenant_id' => $stranger->id]);
        $this->get(route('hives.scan', $hive->qr_token))->assertNotFound();
        $this->get(route('hives.scan', 'neexistujicitoken'))->assertNotFound();
    }

    public function test_super_admin_can_open_any_hive_by_qr(): void
    {
        [$tenant, , $hive] = $this->tenant();
        $admin = User::factory()->create(['is_super_admin' => true]);

        $this->actingAs($admin)->get(route('hives.scan', $hive->qr_token))
            ->assertRedirect(route('hives.show', $hive->id))->assertSessionHas('tenant_id', $tenant->id);
    }

    public function test_labels_page_lists_all_or_selected_hives_of_own_tenant_only(): void
    {
        [$tenant, $owner, $hive] = $this->tenant();
        app(TenantManager::class)->set($tenant);
        $second = Hive::create(['name' => 'Úl 2', 'code' => 'B-2', 'location_id' => $hive->location_id]);
        app(TenantManager::class)->set(null);
        [, , $foreign] = $this->tenant('cizi@example.com', 'Cizí');
        $this->app['auth']->forgetGuards();
        $this->actingAs($owner)->withSession(['tenant_id' => $tenant->id]);

        $this->get(route('hives.labels'))->assertOk()->assertInertia(fn ($p) => $p->has('labels', 2));
        $this->get(route('hives.labels', ['hives' => [$second->id, $foreign->id]]))
            ->assertInertia(fn ($p) => $p->has('labels', 1)->where('labels.0.code', 'B-2')->where('labels.0.qr_url', $second->qrUrl()));
    }

    public function test_hive_can_be_referred_to_by_its_code(): void
    {
        [$tenant, $owner, $hive] = $this->tenant();
        app(TenantManager::class)->set($tenant);
        $hive->update(['code' => 'A-12']);
        app(TenantManager::class)->set(null);

        $token = $owner->createToken('t', ['tenant:'.$tenant->id])->plainTextToken;
        $this->withHeaders(['Authorization' => 'Bearer '.$token, 'Accept' => 'application/json'])
            ->postJson('/api/v1/harvests', ['location' => 'Zahrada', 'hive' => 'A-12', 'amount_kg' => 5])
            ->assertCreated()->assertJsonPath('data.hive.name', 'Úl 1');

        $this->getJson('/api/v1/hives')->assertJsonPath('data.0.code', 'A-12');
    }
}
