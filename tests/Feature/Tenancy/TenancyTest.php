<?php

namespace Tests\Feature\Tenancy;

use App\Actions\Tenants\CreateTenant;
use App\Actions\Tenants\InviteMember;
use App\Enums\TenantRole;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TenancyTest extends TestCase
{
    use RefreshDatabase;

    private function tenantWith(TenantRole $role, string $name = 'Včelařství Test'): array
    {
        $tenant = app(CreateTenant::class)->handle($name, 'owner-'.uniqid().'@example.com');
        $user = User::factory()->create();
        app(InviteMember::class)->handle($tenant, $user->email, $role);

        return [$tenant, $user];
    }

    public function test_super_admin_creates_tenant_with_owner_and_default_roles(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['is_super_admin' => true]);

        $this->actingAs($admin)
            ->post(route('admin.tenants.store'), ['name' => 'Včelín', 'owner_email' => 'Vlastnik@Example.com'])
            ->assertRedirect(route('admin.tenants.index'));

        $tenant = Tenant::where('slug', 'vcelin')->firstOrFail();
        $owner = User::where('email', 'vlastnik@example.com')->firstOrFail();

        $this->assertTrue($tenant->users->contains($owner));
        app(TenantManager::class)->set($tenant);
        $this->assertTrue($owner->fresh()->hasRole('owner'));
        $this->assertTrue($owner->fresh()->can('members.manage'));
    }

    public function test_regular_user_cannot_access_platform_admin(): void
    {
        [, $user] = $this->tenantWith(TenantRole::Owner);

        $this->actingAs($user)->get(route('admin.tenants.index'))->assertForbidden();
    }

    public function test_permissions_apply_only_inside_their_own_tenant(): void
    {
        [$tenantA, $user] = $this->tenantWith(TenantRole::Owner, 'A');
        $tenantB = app(CreateTenant::class)->handle('B', 'b-owner@example.com');
        app(InviteMember::class)->handle($tenantB, $user->email, TenantRole::Viewer);

        $this->actingAs($user)->withSession(['tenant_id' => $tenantA->id])
            ->get(route('members.index'))->assertOk();

        // Nový request = nově načtený uživatel (v testu je jinak cache rolí z prvního requestu).
        $this->actingAs(User::findOrFail($user->id))->withSession(['tenant_id' => $tenantB->id])
            ->get(route('members.index'))->assertForbidden();
    }

    public function test_user_cannot_enter_foreign_tenant(): void
    {
        [, $user] = $this->tenantWith(TenantRole::Owner);
        $foreign = app(CreateTenant::class)->handle('Cizí', 'x@example.com');

        $this->actingAs($user)->post(route('tenants.switch'), ['tenant_id' => $foreign->id])->assertForbidden();
    }

    public function test_owner_can_invite_change_role_and_remove_member(): void
    {
        Notification::fake();
        [$tenant, $owner] = $this->tenantWith(TenantRole::Owner);
        $this->actingAs($owner);

        $this->post(route('members.store'), ['email' => 'novy@example.com', 'role' => 'beekeeper'])->assertRedirect();
        $member = User::where('email', 'novy@example.com')->firstOrFail();

        app(TenantManager::class)->set($tenant);
        $this->assertTrue($member->hasRole('beekeeper'));
        $this->assertTrue($member->can('hives.manage'));
        $this->assertFalse($member->can('members.manage'));

        $this->patch(route('members.update', $member), ['role' => 'viewer'])->assertRedirect();
        $this->assertTrue($member->fresh()->hasRole('viewer'));
        $this->assertFalse($member->fresh()->can('hives.manage'));

        $this->delete(route('members.destroy', $member))->assertRedirect();
        $this->assertFalse($tenant->users()->whereKey($member->id)->exists());
    }

    public function test_viewer_cannot_manage_members(): void
    {
        [, $viewer] = $this->tenantWith(TenantRole::Viewer);

        $this->actingAs($viewer)->post(route('members.store'), ['email' => 'a@example.com', 'role' => 'viewer'])->assertForbidden();
    }

    public function test_last_owner_cannot_be_demoted_or_removed(): void
    {
        app(CreateTenant::class)->handle('Jediný', 'jediny@example.com');
        $owner = User::where('email', 'jediny@example.com')->firstOrFail();
        $this->actingAs($owner);

        $this->patch(route('members.update', $owner), ['role' => 'viewer'])->assertSessionHasErrors('role');
        $this->delete(route('members.destroy', $owner))->assertSessionHasErrors('member');
    }

    public function test_cannot_modify_member_of_another_tenant(): void
    {
        [, $owner] = $this->tenantWith(TenantRole::Owner);
        [, $stranger] = $this->tenantWith(TenantRole::Viewer, 'Jiné');

        $this->actingAs($owner)->delete(route('members.destroy', $stranger))->assertNotFound();
    }

    public function test_user_with_several_tenants_must_pick_one(): void
    {
        [, $user] = $this->tenantWith(TenantRole::Owner, 'A');
        $second = app(CreateTenant::class)->handle('B', 'o@example.com');
        app(InviteMember::class)->handle($second, $user->email, TenantRole::Viewer);

        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('tenants.select'));
        $this->post(route('tenants.switch'), ['tenant_id' => $second->id])->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertOk();
    }

    public function test_belongs_to_tenant_scopes_queries_and_fills_tenant_id(): void
    {
        Schema::create('probe_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->string('name');
        });

        $probe = new class extends Model
        {
            use BelongsToTenant;

            protected $table = 'probe_items';

            public $timestamps = false;

            protected $guarded = [];
        };

        $a = Tenant::create(['name' => 'A', 'slug' => 'a']);
        $b = Tenant::create(['name' => 'B', 'slug' => 'b']);

        app(TenantManager::class)->set($a);
        $probe::create(['name' => 'v A']);
        app(TenantManager::class)->set($b);
        $probe::create(['name' => 'v B']);

        $this->assertSame(['v B'], $probe::pluck('name')->all());
        app(TenantManager::class)->set($a);
        $this->assertSame(['v A'], $probe::pluck('name')->all());
        app(TenantManager::class)->set(null);
        $this->assertSame([], $probe::pluck('name')->all());
    }
}
