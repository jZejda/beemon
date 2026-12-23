import { Head, router, usePage } from '@inertiajs/react';
import PageHeader from '@/components/page-header';
import { JournalForm } from '@/components/journal-form';
import type { JournalFormData } from '@/components/journal-form';
import { JournalList } from '@/components/journal-list';
import type { JournalEntry } from '@/components/journal-list';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { index } from '@/routes/journal';
import type { Auth } from '@/types';

type Filters = {
    hive: number | null;
    location: number | null;
    year: number | null;
};

type Props = {
    entries: JournalEntry[];
    filters: Filters;
    form: JournalFormData;
};

const selectClass =
    'h-9 rounded-md border border-input bg-background px-3 text-sm';

export default function Journal({ entries, filters, form }: Props) {
    const { auth } = usePage<{ auth: Auth }>().props;
    const canManage = auth.can.includes('journal.manage');
    const thisYear = new Date().getFullYear();

    const filter = (change: Partial<Filters>) => {
        const next = { ...filters, ...change };
        const query = Object.fromEntries(
            Object.entries(next).filter(([, v]) => v),
        ) as Record<string, number>;

        router.get(
            index.url({ query }),
            {},
            { preserveState: true, preserveScroll: true },
        );
    };

    return (
        <>
            <Head title="Deník" />
            <div className="space-y-8 p-4">
                <PageHeader
                    image="logbook"
                    title="Deník včelaře"
                    description="Všechny zásahy u včelstev na jednom místě: prohlídky, krmení, ošetření, med i přesuny. Nový zápis přidáš nahoře, pod ním je historie od nejnovějších."
                />

                {canManage && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Nový záznam</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <JournalForm form={form} />
                        </CardContent>
                    </Card>
                )}

                <div className="space-y-3">
                    <div className="flex flex-wrap gap-2">
                        <select
                            aria-label="Stanoviště"
                            className={selectClass}
                            value={filters.location ?? ''}
                            onChange={(e) =>
                                filter({
                                    location: Number(e.target.value) || null,
                                })
                            }
                        >
                            <option value="">Všechna stanoviště</option>
                            {form.locations.map((l) => (
                                <option key={l.id} value={l.id}>
                                    {l.name}
                                </option>
                            ))}
                        </select>
                        <select
                            aria-label="Úl"
                            className={selectClass}
                            value={filters.hive ?? ''}
                            onChange={(e) =>
                                filter({
                                    hive: Number(e.target.value) || null,
                                })
                            }
                        >
                            <option value="">Všechny úly</option>
                            {form.hives.map((h) => (
                                <option key={h.id} value={h.id}>
                                    {[h.name, h.code]
                                        .filter(Boolean)
                                        .join(' · ')}
                                </option>
                            ))}
                        </select>
                        <select
                            aria-label="Rok"
                            className={selectClass}
                            value={filters.year ?? ''}
                            onChange={(e) =>
                                filter({
                                    year: Number(e.target.value) || null,
                                })
                            }
                        >
                            <option value="">Všechny roky</option>
                            {[0, 1, 2, 3, 4, 5].map((n) => (
                                <option key={n} value={thisYear - n}>
                                    {thisYear - n}
                                </option>
                            ))}
                        </select>
                    </div>
                    <JournalList entries={entries} canDelete={canManage} />
                </div>
            </div>
        </>
    );
}

Journal.layout = {
    breadcrumbs: [{ title: 'Deník', href: index() }],
};
