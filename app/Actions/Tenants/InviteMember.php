<?php

namespace App\Actions\Tenants;

use App\Enums\TenantRole;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantManager;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class InviteMember
{
    /**
     * Přidá uživatele do včelařství s rolí. Neexistujícímu uživateli založí účet
     * s náhodným heslem a pošle odkaz pro nastavení hesla.
     */
    public function handle(Tenant $tenant, string $email, TenantRole $role, ?string $name = null): User
    {
        $email = mb_strtolower(trim($email));
        $user = User::where('email', $email)->first();
        $isNew = $user === null;

        if ($isNew) {
            $user = new User([
                'name' => $name ?: Str::before($email, '@'),
                'email' => $email,
                'password' => Str::random(40),
            ]);
            // Odkaz pro nastavení hesla jde na tuto adresu, vlastnictví se ověří jeho použitím.
            $user->email_verified_at = now();
            $user->save();
        }

        $tenant->users()->syncWithoutDetaching([$user->id]);
        $this->assignRole($tenant, $user, $role);

        if ($isNew) {
            Password::sendResetLink(['email' => $email]);
        }

        return $user;
    }

    public function assignRole(Tenant $tenant, User $user, TenantRole $role): void
    {
        $manager = app(TenantManager::class);
        $previous = $manager->get();
        $manager->set($tenant);

        $user->unsetRelation('roles');
        $user->syncRoles([$role->value]);

        $manager->set($previous);
    }
}
