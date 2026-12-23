import { createContext, useContext } from 'react';
import type { ReactNode } from 'react';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { BreadcrumbItem } from '@/types';

/** Ilustrace v public/images/illustrations, jeden soubor pro světlý i tmavý režim. */
export type Illustration =
    | 'apiaries'
    | 'dashboard'
    | 'frame-management'
    | 'gateways'
    | 'hive-boxes'
    | 'hive-management'
    | 'honey-yield'
    | 'logbook'
    | 'members'
    | 'season'
    | 'tenant-management'
    | 'treatments';

/** Drobečková navigace stránky, kterou layout předá do záhlaví. */
export const BreadcrumbsContext = createContext<BreadcrumbItem[]>([]);

/** Záhlaví stránky: ilustrace, název, krátký popis a vpravo případné akce. */
export default function PageHeader({
    title,
    description,
    image,
    actions,
    children,
}: {
    title: ReactNode;
    description?: ReactNode;
    image?: Illustration;
    actions?: ReactNode;
    children?: ReactNode;
}) {
    const breadcrumbs = useContext(BreadcrumbsContext);

    return (
        <header className="flex flex-wrap items-center gap-x-4 gap-y-3 border-b pb-4">
            {/* Horní lišta není, na mobilu se menu otevírá odsud. */}
            <SidebarTrigger className="-ml-1 self-start md:hidden" />
            {image && (
                // Dekorace vedle nadpisu, proto prázdný alt.
                <img
                    src={`/images/illustrations/${image}.webp`}
                    width={512}
                    height={512}
                    alt=""
                    decoding="async"
                    className="size-16 shrink-0 object-contain sm:size-20 md:size-30"
                />
            )}
            <div className="min-w-0 flex-1 basis-48 space-y-1">
                {/* U hlavních stránek by jen opakovala nadpis, u vnořených ukazuje cestu zpět. */}
                {breadcrumbs.length > 1 && (
                    <Breadcrumbs breadcrumbs={breadcrumbs.slice(0, -1)} />
                )}
                <h1 className="text-xl font-semibold tracking-tight">
                    {title}
                </h1>
                {description && (
                    <p className="max-w-3xl text-sm text-muted-foreground">
                        {description}
                    </p>
                )}
                {children}
            </div>
            {actions && <div className="flex flex-wrap gap-2">{actions}</div>}
        </header>
    );
}
