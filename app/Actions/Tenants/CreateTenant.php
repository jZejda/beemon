<?php

namespace App\Actions\Tenants;

use App\Enums\TenantPermission;
use App\Enums\TenantRole;
use App\Models\Tenant;
use App\Support\TenantManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class CreateTenant
{
    public function __construct(private readonly InviteMember $invite) {}

    public function handle(string $name, string $ownerEmail, ?string $ownerName = null): Tenant
    {
        return DB::transaction(function () use ($name, $ownerEmail, $ownerName) {
            $tenant = Tenant::create([
                'name' => $name,
                'slug' => $this->uniqueSlug($name),
            ]);

            $this->createDefaultRoles($tenant);
            $this->invite->handle($tenant, $ownerEmail, TenantRole::Owner, $ownerName);

            return $tenant;
        });
    }

    /** Oprávnění jsou globální, role (a jejich přiřazení) patří vždy jednomu včelařství. */
    public function createDefaultRoles(Tenant $tenant): void
    {
        foreach (TenantPermission::cases() as $permission) {
            Permission::findOrCreate($permission->value, 'web');
        }

        $manager = app(TenantManager::class);
        $previous = $manager->get();
        $manager->set($tenant);

        foreach (TenantRole::cases() as $role) {
            Role::findOrCreate($role->value, 'web')
                ->syncPermissions(array_map(fn (TenantPermission $p) => $p->value, $role->permissions()));
        }

        $manager->set($previous);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'vcelarstvi';
        $slug = $base;
        $i = 2;

        while (Tenant::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
