<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateSuperAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_super_admin_and_prints_a_working_reset_link(): void
    {
        $this->artisan('beemon:create-admin', ['email' => 'Admin@Example.com', '--name' => 'Jirka'])
            ->expectsOutputToContain('/reset-password/')
            ->assertSuccessful();

        $user = User::where('email', 'admin@example.com')->firstOrFail();
        $this->assertTrue($user->is_super_admin);
        $this->assertSame('Jirka', $user->name);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_promotes_existing_user_without_touching_the_password(): void
    {
        $user = User::factory()->create(['email' => 'clen@example.com']);
        $hash = $user->password;

        $this->artisan('beemon:create-admin', ['email' => 'clen@example.com'])->assertSuccessful();

        $this->assertTrue($user->fresh()->is_super_admin);
        $this->assertSame($hash, $user->fresh()->password);
    }

    public function test_rejects_invalid_email(): void
    {
        $this->artisan('beemon:create-admin', ['email' => 'neni-email'])->assertFailed();
        $this->assertSame(0, User::count());
    }
}
