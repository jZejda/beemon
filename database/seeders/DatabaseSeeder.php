<?php

namespace Database\Seeders;

use App\Actions\Tenants\CreateTenant;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Pouze pro lokální vývoj: super admin a ukázkové včelařství.
     * Na produkci se super admin zakládá ručně (artisan tinker).
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $admin = User::factory()->create([
            'name' => 'Super Admin',
            'email' => 'admin@beemon.test',
            'password' => 'password',
        ]);
        $admin->is_super_admin = true;
        $admin->save();

        app(CreateTenant::class)->handle('Ukázkové včelařství', 'vlastnik@beemon.test', 'Vlastník');
        User::where('email', 'vlastnik@beemon.test')->update(['password' => bcrypt('password')]);
    }
}
