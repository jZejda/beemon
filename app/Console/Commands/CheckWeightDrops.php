<?php

namespace App\Console\Commands;

use App\Actions\Monitoring\DetectWeightDrops;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\WeightDropDetected;
use App\Support\TenantManager;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

#[Signature('beemon:check-weight-drops')]
#[Description('Najde úly s prudkým úbytkem váhy, zapíše upozornění a pošle e-mail členům, kteří smějí spravovat úly.')]
class CheckWeightDrops extends Command
{
    public function handle(TenantManager $tenants, DetectWeightDrops $detect): int
    {
        foreach (Tenant::all() as $tenant) {
            $tenants->set($tenant);

            $alerts = $detect->handle();

            if ($alerts->isEmpty()) {
                continue;
            }

            $recipients = $tenant->users()->get()->filter(fn (User $u) => $u->can('hives.manage'));

            if ($recipients->isNotEmpty()) {
                Notification::send($recipients, new WeightDropDetected($tenant, $alerts));
                $alerts->each->update(['notified_at' => now()]);
            }

            $this->info("{$tenant->name}: {$alerts->count()} úlů s úbytkem, upozorněno {$recipients->count()} lidí.");
        }

        $tenants->set(null);

        return self::SUCCESS;
    }
}
