<?php

namespace App\Enums;

/**
 * Oprávnění v rámci včelařství (tenanta). Nové moduly sem přidávají své řádky.
 */
enum TenantPermission: string
{
    case LocationsView = 'locations.view';
    case LocationsManage = 'locations.manage';
    case HivesView = 'hives.view';
    case HivesManage = 'hives.manage';
    case DevicesManage = 'devices.manage';
    case JournalView = 'journal.view';
    case JournalManage = 'journal.manage';
    case HarvestsView = 'harvests.view';
    case HarvestsManage = 'harvests.manage';
    case TreatmentsView = 'treatments.view';
    case TreatmentsManage = 'treatments.manage';
    case MembersView = 'members.view';
    case MembersManage = 'members.manage';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $p) => $p->value, self::cases());
    }
}
