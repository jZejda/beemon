<?php

namespace App\Console\Commands;

use App\Models\Device;
use App\Models\Gateway;
use App\Models\Scopes\TenantScope;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\DevicesSilent;
use App\Support\TenantManager;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

#[Signature('beemon:check-devices')]
#[Description('Pošle správcům e-mail o vahách, které dlouho neposlaly měření (jednou za výpadek).')]
class CheckSilentDevices extends Command
{
    public function handle(TenantManager $tenants): int
    {
        $devices = Device::withoutGlobalScope(TenantScope::class)
            ->silent()
            ->whereNull('silent_notified_at')
            ->with('hive.location')
            ->get()
            ->groupBy('tenant_id');

        $gateways = Gateway::withoutGlobalScope(TenantScope::class)
            ->silent()
            ->whereNull('silent_notified_at')
            ->get()
            ->groupBy('tenant_id');

        foreach ($devices->keys()->merge($gateways->keys())->unique() as $tenantId) {
            $tenant = Tenant::findOrFail($tenantId);
            $tenants->set($tenant);

            // Příjemci: členové, kteří ve včelařství smí spravovat zařízení.
            $recipients = $tenant->users()->get()->filter(fn (User $u) => $u->can('devices.manage'));

            if ($recipients->isEmpty()) {
                $this->warn("{$tenant->name}: žádný příjemce, upozornění se zkusí znovu.");

                continue;
            }

            $silentDevices = $devices->get($tenantId) ?? new Collection;
            $silentGateways = $gateways->get($tenantId) ?? new Collection;

            Notification::send($recipients, new DevicesSilent($tenant, $silentDevices, $silentGateways));

            Device::withoutGlobalScope(TenantScope::class)->whereKey($silentDevices->pluck('id'))->update(['silent_notified_at' => now()]);
            Gateway::withoutGlobalScope(TenantScope::class)->whereKey($silentGateways->pluck('id'))->update(['silent_notified_at' => now()]);

            $this->info("{$tenant->name}: {$silentDevices->count()} mlčících vah, {$silentGateways->count()} bran, upozorněno {$recipients->count()} lidí.");
        }

        $tenants->set(null);

        return self::SUCCESS;
    }
}
