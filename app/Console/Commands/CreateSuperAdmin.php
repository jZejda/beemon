<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

#[Signature('beemon:create-admin {email : E-mail super admina} {--name= : Jméno (u nového účtu)}')]
#[Description('Založí super admina (nebo povýší existujícího uživatele) a vypíše odkaz pro nastavení hesla.')]
class CreateSuperAdmin extends Command
{
    public function handle(): int
    {
        $email = mb_strtolower(trim((string) $this->argument('email')));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error("Neplatný e-mail: {$email}");

            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();

        if (! $user) {
            $user = new User([
                'name' => (string) ($this->option('name') ?: Str::before($email, '@')),
                'email' => $email,
                'password' => Str::random(40),
            ]);
            $user->email_verified_at = now();
        }

        $user->is_super_admin = true;
        $user->save();

        // Odkaz se vypisuje do terminálu, takže funguje i bez nastavené pošty na serveru.
        $token = Password::broker()->createToken($user);
        $url = url('/reset-password/'.$token).'?email='.urlencode($email);

        $this->info("Super admin: {$email}");
        $this->line('Heslo nastavíš tímto odkazem (platí 60 minut):');
        $this->line($url);

        return self::SUCCESS;
    }
}
