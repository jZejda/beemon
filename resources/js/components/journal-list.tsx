import { router } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { destroy } from '@/routes/journal';

export type JournalEntry = {
    key: string;
    kind: 'intervention' | 'treatment' | 'harvest';
    id: number;
    date: string;
    label: string;
    hive: string | null;
    location: string | null;
    summary: string;
    note: string | null;
};

export function JournalList({
    entries,
    canDelete,
}: {
    entries: JournalEntry[];
    canDelete: boolean;
}) {
    if (entries.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">
                Zatím žádné záznamy.
            </p>
        );
    }

    return (
        <ol className="divide-y">
            {entries.map((e) => (
                <li
                    key={e.key}
                    className="flex flex-wrap items-baseline gap-x-3 gap-y-1 py-2 text-sm"
                >
                    <time className="w-24 shrink-0 text-muted-foreground tabular-nums">
                        {new Date(e.date).toLocaleDateString('cs-CZ')}
                    </time>
                    <Badge variant="secondary">{e.label}</Badge>
                    <span className="font-medium">
                        {e.hive ?? `${e.location} (celé stanoviště)`}
                    </span>
                    <span>{e.summary}</span>
                    {e.note && (
                        <span className="text-muted-foreground">{e.note}</span>
                    )}
                    {/* Ošetření a med se mažou ve své evidenci. */}
                    {canDelete && e.kind === 'intervention' && (
                        <Button
                            size="sm"
                            variant="ghost"
                            className="ml-auto"
                            onClick={() => {
                                if (
                                    confirm(
                                        'Smazat záznam? Úl ani nástavky se tím nevrátí, kde byly.',
                                    )
                                ) {
                                    router.delete(destroy.url(e.id), {
                                        preserveScroll: true,
                                    });
                                }
                            }}
                        >
                            Smazat
                        </Button>
                    )}
                </li>
            ))}
        </ol>
    );
}
