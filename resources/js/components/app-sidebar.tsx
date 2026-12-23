import { Link, usePage } from '@inertiajs/react';
import {
    Building2,
    Boxes,
    CalendarDays,
    ClipboardList,
    Droplet,
    FolderGit2,
    Hexagon,
    LayoutGrid,
    NotebookPen,
    MapPin,
    Radio,
    Users,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import { SidebarToggle } from '@/components/sidebar-toggle';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { index as tenantsIndex } from '@/routes/admin/tenants';
import { index as boxesIndex } from '@/routes/boxes';
import { index as gatewaysIndex } from '@/routes/gateways';
import { index as harvestsIndex } from '@/routes/harvests';
import { index as hivesIndex } from '@/routes/hives';
import { index as seasonIndex } from '@/routes/season';
import { index as treatmentsIndex } from '@/routes/treatments';
import { index as journalIndex } from '@/routes/journal';
import { index as locationsIndex } from '@/routes/locations';
import { index as membersIndex } from '@/routes/members';
import { select as tenantSelect } from '@/routes/tenants';
import type { Auth, NavItem, Tenant } from '@/types';

const footerNavItems: NavItem[] = [
    {
        title: 'Repository',
        href: 'https://github.com/jZejda/beemon',
        icon: FolderGit2,
    },
];

export function AppSidebar() {
    const { auth, tenant, tenantCount } = usePage<{
        auth: Auth;
        tenant: Tenant | null;
        tenantCount: number;
    }>().props;

    const mainNavItems: NavItem[] = [];

    if (tenant) {
        mainNavItems.push({
            title: 'Přehled',
            href: dashboard(),
            icon: LayoutGrid,
        });

        if (auth.can.includes('journal.view')) {
            mainNavItems.push({
                title: 'Deník',
                href: journalIndex(),
                icon: NotebookPen,
            });
        }

        if (auth.can.includes('hives.view')) {
            mainNavItems.push({
                title: 'Úly',
                href: hivesIndex(),
                icon: Hexagon,
            });
        }

        if (auth.can.includes('hives.view')) {
            mainNavItems.push({
                title: 'Nástavky',
                href: boxesIndex(),
                icon: Boxes,
            });
        }

        if (auth.can.includes('locations.view')) {
            mainNavItems.push({
                title: 'Stanoviště',
                href: locationsIndex(),
                icon: MapPin,
            });
        }

        if (auth.can.includes('hives.view')) {
            mainNavItems.push({
                title: 'Brány',
                href: gatewaysIndex(),
                icon: Radio,
            });
        }

        if (auth.can.includes('harvests.view')) {
            mainNavItems.push({
                title: 'Med',
                href: harvestsIndex(),
                icon: Droplet,
            });
        }

        if (auth.can.includes('treatments.view')) {
            mainNavItems.push({
                title: 'Ošetření',
                href: treatmentsIndex(),
                icon: ClipboardList,
            });
        }

        if (
            auth.can.includes('hives.view') &&
            auth.can.includes('harvests.view')
        ) {
            mainNavItems.push({
                title: 'Sezóna',
                href: seasonIndex(),
                icon: CalendarDays,
            });
        }

        if (auth.can.includes('members.view')) {
            mainNavItems.push({
                title: 'Členové',
                href: membersIndex(),
                icon: Users,
            });
        }
    }

    if (auth.is_super_admin) {
        mainNavItems.push({
            title: 'Správa včelařství',
            href: tenantsIndex(),
            icon: Building2,
        });
    }

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                {(tenantCount > 1 || auth.is_super_admin) && (
                    <div className="px-4 pb-2 text-xs text-muted-foreground group-data-[collapsible=icon]:hidden">
                        {tenant
                            ? `Včelařství: ${tenant.name}`
                            : 'Žádné včelařství'}{' '}
                        <Link href={tenantSelect()} className="underline">
                            změnit
                        </Link>
                    </div>
                )}
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <SidebarToggle />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
