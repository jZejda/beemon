import { Breadcrumbs } from '@/components/breadcrumbs';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';

export function AppSidebarHeader({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItemType[];
}) {
    return (
        <header className="flex h-11 shrink-0 items-center gap-2 px-6 md:px-4">
            <div className="flex items-center gap-2">
                <SidebarTrigger className="-ml-1" />
                {/* U hlavních stránek by jen opakovala nadpis, u vnořených ukazuje cestu zpět. */}
                {breadcrumbs.length > 1 && (
                    <Breadcrumbs breadcrumbs={breadcrumbs} />
                )}
            </div>
        </header>
    );
}
