import { Head, Link, router } from '@inertiajs/react';
import type { ReactNode } from 'react';
import PageHeader from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { deltaKg, kg } from '@/lib/format';
import { index } from '@/routes/ingest-log';

type Tab = 'readings' | 'environment' | 'errors';
type Row = {
    id: number;
    measured_at?: string;
    received_at: string | null;
    source: string | null;
    hive?: string | null;
    weight_g?: number;
    delta_g?: number | null;
    temperature_c?: string | null;
    humidity_pct?: string | null;
    battery_v?: string | null;
    endpoint?: string;
    status?: number;
    reason?: string;
    payload?: string | null;
    ip?: string | null;
};
type Filters = {
    gateway: number | null;
    hive: number | null;
    from: string | null;
    to: string | null;
};
type Props = {
    tab: Tab;
    filters: Filters;
    rows: Row[];
    previousUrl: string | null;
    nextUrl: string | null;
    gateways: { id: number; name: string }[];
    hives: { id: number; name: string }[];
    keepDays: number;
};

const tabs: Record<Tab, string> = {
    readings: 'Váhy',
    environment: 'Stanoviště',
    errors: 'Odmítnuté',
};

const selectClass =
    'h-9 rounded-md border border-input bg-background px-3 text-sm';

// Se sekundami, při ladění firmwaru na nich záleží.
const time = (iso: string | null | undefined) =>
    iso
        ? new Date(iso).toLocaleString('cs-CZ', {
              dateStyle: 'short',
              timeStyle: 'medium',
          })
        : '—';

const unit = (value: string | null | undefined, suffix: string) =>
    value == null ? '—' : `${Number(value).toLocaleString('cs-CZ')} ${suffix}`;

const columns: Record<Tab, [string, (row: Row) => ReactNode][]> = {
    readings: [
        ['Změřeno', (r) => time(r.measured_at)],
        ['Přijato', (r) => time(r.received_at)],
        ['Váha', (r) => r.source ?? '—'],
        ['Úl', (r) => r.hive ?? '—'],
        ['Hmotnost', (r) => kg(r.weight_g)],
        ['Změna', (r) => deltaKg(r.delta_g)],
        ['Teplota', (r) => unit(r.temperature_c, '°C')],
        ['Baterie', (r) => unit(r.battery_v, 'V')],
    ],
    environment: [
        ['Změřeno', (r) => time(r.measured_at)],
        ['Přijato', (r) => time(r.received_at)],
        ['Brána', (r) => r.source ?? '—'],
        ['Teplota', (r) => unit(r.temperature_c, '°C')],
        ['Vlhkost', (r) => unit(r.humidity_pct, '%')],
        ['Baterie', (r) => unit(r.battery_v, 'V')],
    ],
    errors: [
        ['Přijato', (r) => time(r.received_at)],
        ['Odkud', (r) => r.source],
        ['Stav', (r) => r.status],
        ['Důvod', (r) => r.reason],
        [
            'Požadavek',
            (r) => (
                <details>
                    <summary className="cursor-pointer text-muted-foreground">
                        zobrazit
                    </summary>
                    <p className="mt-1 text-xs text-muted-foreground">
                        POST /{r.endpoint}
                        {r.ip && ` z ${r.ip}`}
                    </p>
                    <pre className="max-w-md overflow-x-auto rounded bg-muted p-2 text-xs whitespace-pre-wrap">
                        {r.payload ?? '(prázdný)'}
                    </pre>
                </details>
            ),
        ],
    ],
};

export default function IngestLog({
    tab,
    filters,
    rows,
    previousUrl,
    nextUrl,
    gateways,
    hives,
    keepDays,
}: Props) {
    const url = (patch: Partial<Filters & { tab: Tab }>) => {
        const query = { tab, ...filters, ...patch };

        return index.url({
            query: Object.fromEntries(
                Object.entries(query).filter(([, value]) => value !== null),
            ) as Record<string, string | number>,
        });
    };
    const apply = (patch: Partial<Filters>) =>
        router.get(url(patch), {}, { preserveScroll: true });

    return (
        <>
            <Head title="Log měření" />
            <div className="space-y-6 p-4">
                <PageHeader
                    image="gateways"
                    title="Log měření"
                    description={
                        tab === 'errors'
                            ? `Požadavky z vah a bran, které server odmítl, i s důvodem. Uchovávají se ${keepDays} dní.`
                            : 'Co přesně dorazilo z vah a bran, od nejnovějších. Hodí se při ladění zařízení.'
                    }
                />

                <div className="flex gap-2">
                    {(Object.keys(tabs) as Tab[]).map((key) => (
                        <Button
                            key={key}
                            variant={key === tab ? 'default' : 'outline'}
                            asChild
                        >
                            <Link href={url({ tab: key })}>{tabs[key]}</Link>
                        </Button>
                    ))}
                </div>

                <div className="flex flex-wrap items-end gap-3">
                    <div className="grid gap-1">
                        <Label htmlFor="gateway">Brána</Label>
                        <select
                            id="gateway"
                            className={selectClass}
                            value={filters.gateway ?? ''}
                            onChange={(e) =>
                                apply({
                                    gateway: Number(e.target.value) || null,
                                })
                            }
                        >
                            <option value="">Všechny</option>
                            {gateways.map((g) => (
                                <option key={g.id} value={g.id}>
                                    {g.name}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div className="grid gap-1">
                        <Label htmlFor="hive">Úl</Label>
                        <select
                            id="hive"
                            className={selectClass}
                            value={filters.hive ?? ''}
                            onChange={(e) =>
                                apply({ hive: Number(e.target.value) || null })
                            }
                        >
                            <option value="">Všechny</option>
                            {hives.map((h) => (
                                <option key={h.id} value={h.id}>
                                    {h.name}
                                </option>
                            ))}
                        </select>
                    </div>
                    {(['from', 'to'] as const).map((field) => (
                        <div key={field} className="grid gap-1">
                            <Label htmlFor={field}>
                                {field === 'from' ? 'Od' : 'Do'}
                            </Label>
                            <Input
                                id={field}
                                type="date"
                                value={filters[field] ?? ''}
                                onChange={(e) =>
                                    apply({ [field]: e.target.value || null })
                                }
                            />
                        </div>
                    ))}
                    <Button
                        variant="outline"
                        onClick={() => router.reload({ only: ['rows'] })}
                    >
                        Obnovit
                    </Button>
                </div>

                <div className="overflow-x-auto rounded-xl border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left">
                            <tr>
                                {columns[tab].map(([title]) => (
                                    <th key={title} className="p-2">
                                        {title}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {rows.map((row) => (
                                <tr key={row.id} className="border-t align-top">
                                    {columns[tab].map(([title, cell]) => (
                                        <td
                                            key={title}
                                            className={`p-2 ${title === 'Důvod' ? '' : 'whitespace-nowrap'}`}
                                        >
                                            {cell(row)}
                                        </td>
                                    ))}
                                </tr>
                            ))}
                        </tbody>
                    </table>
                    {rows.length === 0 && (
                        <p className="p-4 text-sm text-muted-foreground">
                            Nic tu není.
                        </p>
                    )}
                </div>

                {(previousUrl || nextUrl) && (
                    <div className="flex justify-between">
                        {previousUrl ? (
                            <Button variant="outline" asChild>
                                <Link href={previousUrl}>Novější</Link>
                            </Button>
                        ) : (
                            <span />
                        )}
                        {nextUrl && (
                            <Button variant="outline" asChild>
                                <Link href={nextUrl}>Starší</Link>
                            </Button>
                        )}
                    </div>
                )}
            </div>
        </>
    );
}

IngestLog.layout = {
    breadcrumbs: [{ title: 'Log měření', href: index() }],
};
