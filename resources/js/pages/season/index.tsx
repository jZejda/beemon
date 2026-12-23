import { Head, Link } from '@inertiajs/react';
import {
    Bar,
    BarChart,
    CartesianGrid,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
import PageHeader from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { deltaKg, kg } from '@/lib/format';
import { show } from '@/routes/hives';
import { index } from '@/routes/season';

type Hive = {
    id: number;
    name: string;
    location: string | null;
    start_g: number | null;
    peak_g: number | null;
    peak_at: string | null;
    end_g: number | null;
    peak_gain_g: number | null;
    net_g: number | null;
    honey_kg: number;
};
type Location = {
    id: number;
    name: string;
    hives: number;
    honey_kg: number;
    harvests: number;
    treatments: number;
};

type Props = {
    year: number;
    availableYears: number[];
    totals: {
        honey_kg: number;
        harvests: number;
        treatments: number;
        hives: number;
        honey_per_hive_kg: number | null;
    };
    months: { month: number; honey_kg: number }[];
    locations: Location[];
    hives: Hive[];
    years: { year: number; honey_kg: number; harvests: number }[];
};

const nf = new Intl.NumberFormat('cs-CZ', { maximumFractionDigits: 2 });
const monthName = (m: number) =>
    new Date(2000, m - 1, 1).toLocaleString('cs-CZ', { month: 'short' });

export default function Season({
    year,
    availableYears,
    totals,
    months,
    locations,
    hives,
    years,
}: Props) {
    const chart = months.map((m) => ({
        name: monthName(m.month),
        kg: m.honey_kg,
    }));
    const hasHoney = totals.honey_kg > 0;

    return (
        <>
            <Head title={`Sezóna ${year}`} />
            <div className="space-y-8 p-4">
                <PageHeader
                    image="season"
                    title={`Sezóna ${year}`}
                    description="Souhrn roku: vytočený med, ošetření a vývoj vah úlů. Jiný rok přepneš tlačítky."
                    actions={
                        <>
                            <div className="flex flex-wrap gap-2">
                                {availableYears.map((y) => (
                                    <Button
                                        key={y}
                                        size="sm"
                                        variant={
                                            y === year ? 'default' : 'outline'
                                        }
                                        asChild
                                    >
                                        <Link
                                            href={index.url({
                                                query: { year: y },
                                            })}
                                        >
                                            {y}
                                        </Link>
                                    </Button>
                                ))}
                            </div>
                        </>
                    }
                />
                <div className="grid gap-4 md:grid-cols-4">
                    <Stat
                        title="Vytočeno celkem"
                        value={`${nf.format(totals.honey_kg)} kg`}
                    />
                    <Stat
                        title="Na jeden úl"
                        value={
                            totals.honey_per_hive_kg != null
                                ? `${nf.format(totals.honey_per_hive_kg)} kg`
                                : '—'
                        }
                    />
                    <Stat title="Vytočení" value={String(totals.harvests)} />
                    <Stat title="Ošetření" value={String(totals.treatments)} />
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Vytočený med po měsících</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {hasHoney ? (
                            <div className="h-64 w-full">
                                <ResponsiveContainer>
                                    <BarChart
                                        data={chart}
                                        margin={{ left: 8, right: 16, top: 8 }}
                                    >
                                        <CartesianGrid
                                            strokeDasharray="3 3"
                                            strokeOpacity={0.3}
                                            vertical={false}
                                        />
                                        <XAxis dataKey="name" />
                                        <YAxis unit=" kg" width={70} />
                                        <Tooltip
                                            formatter={(v) => [
                                                `${nf.format(Number(v))} kg`,
                                                'Med',
                                            ]}
                                            cursor={{ fillOpacity: 0.1 }}
                                        />
                                        <Bar
                                            dataKey="kg"
                                            fill="var(--primary)"
                                            radius={[4, 4, 0, 0]}
                                            isAnimationActive={false}
                                        />
                                    </BarChart>
                                </ResponsiveContainer>
                            </div>
                        ) : (
                            <p className="py-10 text-center text-sm text-muted-foreground">
                                V roce {year} není zapsané žádné vytočení.
                            </p>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Stanoviště</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <Table
                            head={[
                                'Stanoviště',
                                'Úlů',
                                'Med',
                                'Vytočení',
                                'Ošetření',
                            ]}
                            rows={locations.map((l) => [
                                l.name,
                                String(l.hives),
                                `${nf.format(l.honey_kg)} kg`,
                                String(l.harvests),
                                String(l.treatments),
                            ])}
                            empty="Žádná stanoviště."
                        />
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Úly: vývoj váhy v roce</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead className="text-left text-muted-foreground">
                                    <tr>
                                        <th className="py-2">Úl</th>
                                        <th>Stanoviště</th>
                                        <th>Na začátku</th>
                                        <th>Vrchol</th>
                                        <th>Přírůstek k vrcholu</th>
                                        <th>Na konci</th>
                                        <th>Čistá změna</th>
                                        <th>Med z úlu</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {hives.map((h) => (
                                        <tr key={h.id} className="border-t">
                                            <td className="py-2 font-medium">
                                                <Link
                                                    href={show(h.id)}
                                                    className="underline-offset-4 hover:underline"
                                                >
                                                    {h.name}
                                                </Link>
                                            </td>
                                            <td>{h.location ?? '—'}</td>
                                            <td>{kg(h.start_g)}</td>
                                            <td>
                                                {kg(h.peak_g)}
                                                {h.peak_at && (
                                                    <span className="block text-xs text-muted-foreground">
                                                        {new Date(
                                                            h.peak_at,
                                                        ).toLocaleDateString(
                                                            'cs-CZ',
                                                        )}
                                                    </span>
                                                )}
                                            </td>
                                            <td className="font-medium text-green-700 dark:text-green-500">
                                                {deltaKg(h.peak_gain_g)}
                                            </td>
                                            <td>{kg(h.end_g)}</td>
                                            <td>{deltaKg(h.net_g)}</td>
                                            <td>
                                                {h.honey_kg > 0
                                                    ? `${nf.format(h.honey_kg)} kg`
                                                    : '—'}
                                            </td>
                                        </tr>
                                    ))}
                                    {hives.length === 0 && (
                                        <tr>
                                            <td
                                                className="py-2 text-muted-foreground"
                                                colSpan={8}
                                            >
                                                Žádné úly.
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                        <p className="text-xs text-muted-foreground">
                            Přírůstek k vrcholu ukazuje sílu snůšky. Čistá změna
                            je po vytočení medu nižší, protože med z úlu odešel.
                            „Med z úlu“ je jen med zapsaný přímo k úlu, ostatní
                            je vidět u stanoviště.
                        </p>
                    </CardContent>
                </Card>

                {years.length > 1 && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Srovnání let</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <Table
                                head={['Rok', 'Med', 'Vytočení']}
                                rows={years.map((y) => [
                                    String(y.year),
                                    `${nf.format(y.honey_kg)} kg`,
                                    String(y.harvests),
                                ])}
                                empty=""
                            />
                        </CardContent>
                    </Card>
                )}
            </div>
        </>
    );
}

function Stat({ title, value }: { title: string; value: string }) {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-sm font-medium text-muted-foreground">
                    {title}
                </CardTitle>
            </CardHeader>
            <CardContent>
                <div className="text-3xl font-semibold">{value}</div>
            </CardContent>
        </Card>
    );
}

function Table({
    head,
    rows,
    empty,
}: {
    head: string[];
    rows: string[][];
    empty: string;
}) {
    return (
        <table className="w-full text-sm">
            <thead className="text-left text-muted-foreground">
                <tr>
                    {head.map((h) => (
                        <th key={h} className="py-2">
                            {h}
                        </th>
                    ))}
                </tr>
            </thead>
            <tbody>
                {rows.map((r, i) => (
                    <tr key={i} className="border-t">
                        {r.map((c, j) => (
                            <td
                                key={j}
                                className={
                                    'py-2 ' + (j === 0 ? 'font-medium' : '')
                                }
                            >
                                {c}
                            </td>
                        ))}
                    </tr>
                ))}
                {rows.length === 0 && (
                    <tr>
                        <td
                            className="py-2 text-muted-foreground"
                            colSpan={head.length}
                        >
                            {empty}
                        </td>
                    </tr>
                )}
            </tbody>
        </table>
    );
}

Season.layout = {
    breadcrumbs: [{ title: 'Sezóna', href: index() }],
};
