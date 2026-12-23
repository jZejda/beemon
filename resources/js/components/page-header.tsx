import type { ReactNode } from 'react';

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
    return (
        <header className="flex flex-wrap items-center gap-x-4 gap-y-3 border-b pb-4">
            {image && (
                // Dekorace vedle nadpisu, proto prázdný alt.
                <img
                    src={`/images/illustrations/${image}.webp`}
                    width={512}
                    height={512}
                    alt=""
                    decoding="async"
                    className="size-16 shrink-0 object-contain sm:size-20"
                />
            )}
            <div className="min-w-0 flex-1 basis-60 space-y-1">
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
