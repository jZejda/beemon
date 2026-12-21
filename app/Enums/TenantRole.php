<?php

namespace App\Enums;

/**
 * Výchozí role každého včelařství. Vytvoří se při založení tenanta
 * a oprávnění k nim se dají později upravovat.
 */
enum TenantRole: string
{
    case Owner = 'owner';
    case Manager = 'manager';
    case Beekeeper = 'beekeeper';
    case Viewer = 'viewer';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Vlastník',
            self::Manager => 'Správce',
            self::Beekeeper => 'Včelař',
            self::Viewer => 'Pozorovatel',
        };
    }

    /** @return array<int, TenantPermission> */
    public function permissions(): array
    {
        return match ($this) {
            self::Owner => TenantPermission::cases(),
            self::Manager => collect(TenantPermission::cases())
                ->reject(fn (TenantPermission $p) => $p === TenantPermission::MembersManage)
                ->values()
                ->all(),
            self::Beekeeper => [
                TenantPermission::LocationsView,
                TenantPermission::HivesView,
                TenantPermission::HivesManage,
                TenantPermission::JournalView,
                TenantPermission::JournalManage,
                TenantPermission::HarvestsView,
                TenantPermission::HarvestsManage,
                TenantPermission::TreatmentsView,
                TenantPermission::TreatmentsManage,
            ],
            self::Viewer => [
                TenantPermission::LocationsView,
                TenantPermission::HivesView,
                TenantPermission::JournalView,
                TenantPermission::HarvestsView,
                TenantPermission::TreatmentsView,
            ],
        };
    }
}
