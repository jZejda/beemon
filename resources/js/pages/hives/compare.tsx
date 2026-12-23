import { Head, Link, router } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import {
    CartesianGrid,
    Legend,
    Line,
    LineChart,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
import PageHeader from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { dateTime } from '@/lib/format';
import { compare, index } from '@/routes/hives';

type HiveOption = { id: number; name: string; location: string | null };
type Row = { t: number } & Record<string, number>;
type Range = '24h' | '7d' | '30d' | '90d';
type Props = {
    hives: HiveOption[];
    selected: number[];
    range: Range;
    maxHives: number;
    rows: Row[];
};

const ranges: { value: Range; label: string }[] = [
    { value: '24h', label: '24 hodin' },
    { value: '7d', label: '7 dní' },
    { value: '30d', label: '30 dní' },
    { value: '90d', label: '90 dní' },
];

// Barvy odolné vůči barvosleposti (Okabe–Ito); úl má barvu podle pořadí v seznamu, ne podle výběru.
const palette = [
    '#0072B2',
    '#E69F00',
    '#009E73',
    '#D55E00',
    '#CC79A7',
    '#56B4E9',
    '#7F7F7F',
    '#A6761D',
];

export default function Compare({
    hives,
    selected,
    range,
    maxHives,
    rows,
}: Props) {
    const [mode, setMode] = useState<'change' | 'absolute'>('change');
    const color = (id: number) =>
        palette[hives.findIndex((h) => h.id === id) % palette.length];
    const selectedHives = hives.filter((h) => selected.includes(h.id));

    const go = (nextSelected: number[], nextRange: Range) =>
        router.get(
            compare.url({ query: { hives: nextSelected, range: nextRange } }),
            {},
            { preserveState: true, preserveScroll: true, replace: true },
        );

    const toggle = (id: number, checked: boolean) => {
        const next = checked
            ? [...selected, id]
            : selected.filter((x) => x !== id);
        go(next.slice(0, maxHives), range);
    };

    // Režim změny: každý úl se posune tak, aby začínal na nule (úly mají různou hmotnost, rozdíly v čase jsou srovnatelné).
    const data = useMemo(() => {
        if (mode === 'absolute') return rows;

        const base: Record<string, number> = {};
        return rows.map((row) => {
            const out: Row = { t: row.t };
            for (const h of selected) {
                const v = row[String(h)];
                if (v === undefined) continue;
                base[h] ??= v;
                out[String(h)] = Math.round((v - base[h]) * 100) / 100;
            }
            return out;
        });
    }, [rows, mode, selected]);

    return (
        <>
            <Head title="Porovnání úlů" />
            <div className="space-y-6 p-4">
                <PageHeader
                    image="hive-management"
                    title="Porovnání úlů"
                    description="Váhy vybraných úlů v jednom grafu, ať vidíš, které včelstvo přibírá a které zaostává."
                />

                <div className="grid gap-6 lg:grid-cols-[16rem_1fr]">
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">
                                Úly (max. {maxHives})
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {hives.map((h) => {
                                const checked = selected.includes(h.id);
                                return (
                                    <div
                                        key={h.id}
                                        className="flex items-center gap-2"
                                    >
                                        <Checkbox
                                            id={`hive-${h.id}`}
                                            checked={checked}
                                            disabled={
                                                !checked &&
                                                selected.length >= maxHives
                                            }
                                            onCheckedChange={(v) =>
                                                toggle(h.id, v === true)
                                            }
                                        />
                                        <span
                                            className="size-3 rounded-full"
                                            style={{ background: color(h.id) }}
                                        />
                                        <Label
                                            htmlFor={`hive-${h.id}`}
                                            className="flex-1 cursor-pointer"
                                        >
                                            {h.name}
                                            {h.location && (
                                                <span className="block text-xs text-muted-foreground">
                                                    {h.location}
                                                </span>
                                            )}
                                        </Label>
                                    </div>
                                );
                            })}
                            {hives.length === 0 && (
                                <p className="text-sm text-muted-foreground">
                                    Zatím žádné úly.
                                </p>
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-2">
                            <div className="flex gap-2">
                                {ranges.map((r) => (
                                    <Button
                                        key={r.value}
                                        size="sm"
                                        variant={
                                            r.value === range
                                                ? 'default'
                                                : 'outline'
                                        }
                                        onClick={() => go(selected, r.value)}
                                    >
                                        {r.label}
                                    </Button>
                                ))}
                            </div>
                            <div className="flex gap-2">
                                <Button
                                    size="sm"
                                    variant={
                                        mode === 'change'
                                            ? 'default'
                                            : 'outline'
                                    }
                                    onClick={() => setMode('change')}
                                >
                                    Změna od začátku
                                </Button>
                                <Button
                                    size="sm"
                                    variant={
                                        mode === 'absolute'
                                            ? 'default'
                                            : 'outline'
                                    }
                                    onClick={() => setMode('absolute')}
                                >
                                    Celková váha
                                </Button>
                            </div>
                        </CardHeader>
                        <CardContent>
                            {selectedHives.length === 0 || data.length === 0 ? (
                                <p className="py-16 text-center text-sm text-muted-foreground">
                                    {selectedHives.length === 0
                                        ? 'Vyber aspoň jeden úl.'
                                        : 'V tomto období nejsou žádná měření.'}
                                </p>
                            ) : (
                                <div className="h-96 w-full">
                                    <ResponsiveContainer>
                                        <LineChart
                                            data={data}
                                            margin={{
                                                left: 8,
                                                right: 16,
                                                top: 8,
                                            }}
                                        >
                                            <CartesianGrid
                                                strokeDasharray="3 3"
                                                strokeOpacity={0.3}
                                            />
                                            <XAxis
                                                dataKey="t"
                                                type="number"
                                                scale="time"
                                                domain={['dataMin', 'dataMax']}
                                                tickFormatter={(v) =>
                                                    new Date(v).toLocaleString(
                                                        'cs-CZ',
                                                        {
                                                            day: 'numeric',
                                                            month: 'numeric',
                                                            hour:
                                                                range === '24h'
                                                                    ? '2-digit'
                                                                    : undefined,
                                                            minute:
                                                                range === '24h'
                                                                    ? '2-digit'
                                                                    : undefined,
                                                        },
                                                    )
                                                }
                                            />
                                            <YAxis
                                                domain={['auto', 'auto']}
                                                width={
                                                    mode === 'change' ? 80 : 70
                                                }
                                                tickFormatter={(v) =>
                                                    `${mode === 'change' && v > 0 ? '+' : ''}${Number(v).toFixed(1)}`
                                                }
                                                unit=" kg"
                                            />
                                            <Tooltip
                                                labelFormatter={(v) =>
                                                    dateTime(
                                                        new Date(
                                                            v as number,
                                                        ).toISOString(),
                                                    )
                                                }
                                                formatter={(v) =>
                                                    `${mode === 'change' && Number(v) > 0 ? '+' : ''}${Number(v).toFixed(2)} kg`
                                                }
                                            />
                                            <Legend />
                                            {selectedHives.map((h) => (
                                                <Line
                                                    key={h.id}
                                                    type="monotone"
                                                    dataKey={String(h.id)}
                                                    name={h.name}
                                                    stroke={color(h.id)}
                                                    strokeWidth={2}
                                                    dot={false}
                                                    connectNulls
                                                    isAnimationActive={false}
                                                />
                                            ))}
                                        </LineChart>
                                    </ResponsiveContainer>
                                </div>
                            )}
                            <p className="mt-3 text-xs text-muted-foreground">
                                {mode === 'change'
                                    ? 'Každý úl začíná na nule, graf ukazuje přírůstek nebo úbytek za zvolené období.'
                                    : 'Naměřená celková váha včetně úlu a nástavků.'}
                            </p>
                        </CardContent>
                    </Card>
                </div>

                <Button variant="outline" asChild>
                    <Link href={index()}>Zpět na úly</Link>
                </Button>
            </div>
        </>
    );
}

Compare.layout = {
    breadcrumbs: [
        { title: 'Úly', href: index() },
        { title: 'Porovnání', href: compare() },
    ],
};
