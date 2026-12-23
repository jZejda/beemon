import { Form, Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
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
import { DeviceMoveDialog } from '@/components/device-move-dialog';
import type { MoveTarget } from '@/components/device-move-dialog';
import { EnvironmentCharts } from '@/components/environment-charts';
import type { EnvironmentSeries } from '@/components/environment-charts';
import { HiveEditDialog } from '@/components/hive-edit-dialog';
import InputError from '@/components/input-error';
import { JournalForm } from '@/components/journal-form';
import type { JournalFormData } from '@/components/journal-form';
import { JournalList } from '@/components/journal-list';
import type { JournalEntry } from '@/components/journal-list';
import { NewKey } from '@/components/new-key';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dateTime, deltaKg, kg } from '@/lib/format';
import { index as ingestLog } from '@/routes/ingest-log';
import {
    destroy as destroyDevice,
    regenerate,
    store as storeDevice,
    update as updateDevice,
} from '@/routes/devices';
import { show as showGateway } from '@/routes/gateways';
import { destroy as destroyHive, index, show, labels } from '@/routes/hives';
import { index as journalIndex } from '@/routes/journal';
import type { Auth } from '@/types';
import PageHeader from '@/components/page-header';

type Point = { t: string; weight_g: number; temperature_c: number | null };
type DeviceRow = {
    id: number;
    name: string;
    api_key_hint: string | null;
    channel: string | null;
    gateway: { id: number; name: string; location_id: number } | null;
    active: boolean;
    last_seen_at: string | null;
    silent: boolean;
};
type Props = {
    hive: {
        id: number;
        name: string;
        code: string | null;
        description: string | null;
        location_id: number;
        location: { id: number; name: string } | null;
        qr_url: string;
    };
    locations: { id: number; name: string }[];
    range: '24h' | '7d' | '30d';
    points: Point[];
    devices: DeviceRow[];
    moveTargets: (MoveTarget & { location_id: number })[];
    environment: EnvironmentSeries[];
    newKey: { device: string; key: string } | null;
    journal: JournalEntry[] | null;
    journalForm: JournalFormData | null;
};

const ranges: { value: Props['range']; label: string }[] = [
    { value: '24h', label: '24 hodin' },
    { value: '7d', label: '7 dní' },
    { value: '30d', label: '30 dní' },
];

export default function HiveShow({
    hive,
    locations,
    range,
    points,
    devices,
    moveTargets,
    environment,
    newKey,
    journal,
    journalForm,
}: Props) {
    const { auth } = usePage<{ auth: Auth }>().props;
    const canDevices = auth.can.includes('devices.manage');
    const canManage = auth.can.includes('hives.manage');
    const [editing, setEditing] = useState(false);
    const [recording, setRecording] = useState(false);
    const [moving, setMoving] = useState<DeviceRow | null>(null);

    const first = points[0];
    const last = points[points.length - 1];
    const change = first && last ? last.weight_g - first.weight_g : null;
    const data = points.map((p) => ({
        t: new Date(p.t).getTime(),
        kg: p.weight_g / 1000,
        temp: p.temperature_c,
    }));

    return (
        <>
            <Head title={hive.name} />
            <div className="space-y-8 p-4">
                <PageHeader
                    image="hive-management"
                    title={
                        <>
                            {hive.name}
                            {hive.code && (
                                <Badge
                                    variant="secondary"
                                    className="ml-2 align-middle font-mono"
                                >
                                    {hive.code}
                                </Badge>
                            )}
                        </>
                    }
                    description={
                        hive.location
                            ? `Stanoviště ${hive.location.name}. Váha, prostředí, deník zásahů a váhy připojené k tomuto úlu.`
                            : 'Váha, prostředí, deník zásahů a váhy připojené k tomuto úlu.'
                    }
                    actions={
                        <>
                            <Button variant="outline" asChild>
                                <Link
                                    href={labels.url({
                                        query: { hives: [hive.id] },
                                    })}
                                >
                                    Štítek s QR
                                </Link>
                            </Button>
                            {canManage && (
                                <Button onClick={() => setEditing(true)}>
                                    Upravit
                                </Button>
                            )}
                        </>
                    }
                >
                    {hive.description && (
                        <p className="max-w-prose text-sm whitespace-pre-line">
                            {hive.description}
                        </p>
                    )}
                </PageHeader>

                {journal && (
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between">
                            <CardTitle>Deník</CardTitle>
                            <div className="flex gap-2">
                                <Button size="sm" variant="outline" asChild>
                                    <Link
                                        href={journalIndex.url({
                                            query: { hive: hive.id },
                                        })}
                                    >
                                        Celá historie
                                    </Link>
                                </Button>
                                {journalForm && (
                                    <Button
                                        size="sm"
                                        onClick={() => setRecording(!recording)}
                                    >
                                        {recording ? 'Zavřít' : 'Zapsat zásah'}
                                    </Button>
                                )}
                            </div>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            {recording && journalForm && (
                                <JournalForm
                                    key={hive.id}
                                    form={journalForm}
                                    preselected={[hive.id]}
                                    onSuccess={() => setRecording(false)}
                                />
                            )}
                            <JournalList
                                entries={journal}
                                canDelete={journalForm !== null}
                            />
                        </CardContent>
                    </Card>
                )}

                <Card>
                    <CardHeader className="flex flex-row items-center justify-between">
                        <CardTitle>Váha úlu</CardTitle>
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
                                    asChild
                                >
                                    <Link
                                        href={show.url(hive.id, {
                                            query: { range: r.value },
                                        })}
                                        preserveScroll
                                    >
                                        {r.label}
                                    </Link>
                                </Button>
                            ))}
                        </div>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <div className="flex flex-wrap gap-8 text-sm">
                            <div>
                                <div className="text-muted-foreground">
                                    Aktuálně
                                </div>
                                <div className="text-2xl font-semibold">
                                    {kg(last?.weight_g)}
                                </div>
                            </div>
                            <div>
                                <div className="text-muted-foreground">
                                    Změna za období
                                </div>
                                <div className="text-2xl font-semibold">
                                    {deltaKg(change)}
                                </div>
                            </div>
                            <div>
                                <div className="text-muted-foreground">
                                    Teplota
                                </div>
                                <div className="text-2xl font-semibold">
                                    {last?.temperature_c != null
                                        ? `${last.temperature_c} °C`
                                        : '—'}
                                </div>
                            </div>
                        </div>

                        {data.length === 0 ? (
                            <p className="py-12 text-center text-sm text-muted-foreground">
                                V tomto období nejsou žádná měření.
                            </p>
                        ) : (
                            <div className="h-80 w-full">
                                <ResponsiveContainer>
                                    <LineChart
                                        data={data}
                                        margin={{ left: 8, right: 16, top: 8 }}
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
                                                            range === '30d'
                                                                ? undefined
                                                                : '2-digit',
                                                        minute:
                                                            range === '30d'
                                                                ? undefined
                                                                : '2-digit',
                                                    },
                                                )
                                            }
                                        />
                                        <YAxis
                                            yAxisId="kg"
                                            domain={['auto', 'auto']}
                                            tickFormatter={(v) =>
                                                `${Number(v).toFixed(1)}`
                                            }
                                            unit=" kg"
                                            width={70}
                                        />
                                        <YAxis
                                            yAxisId="temp"
                                            orientation="right"
                                            unit=" °C"
                                            width={60}
                                            tickFormatter={(v) =>
                                                `${Math.round(v)}`
                                            }
                                        />
                                        <Tooltip
                                            labelFormatter={(v) =>
                                                dateTime(
                                                    new Date(
                                                        v as number,
                                                    ).toISOString(),
                                                )
                                            }
                                            formatter={(v, name) => [
                                                name === 'Váha'
                                                    ? `${Number(v).toFixed(2)} kg`
                                                    : `${Number(v).toFixed(1)} °C`,
                                                name,
                                            ]}
                                        />
                                        <Legend />
                                        <Line
                                            yAxisId="temp"
                                            type="monotone"
                                            dataKey="temp"
                                            name="Teplota"
                                            stroke="#f59e0b"
                                            strokeWidth={1.5}
                                            dot={false}
                                            connectNulls
                                            isAnimationActive={false}
                                        />
                                        <Line
                                            yAxisId="kg"
                                            type="monotone"
                                            dataKey="kg"
                                            name="Váha"
                                            stroke="var(--primary)"
                                            strokeWidth={2}
                                            dot={false}
                                            isAnimationActive={false}
                                        />
                                    </LineChart>
                                </ResponsiveContainer>
                            </div>
                        )}
                    </CardContent>
                </Card>

                {environment.length > 0 && (
                    <Card>
                        <CardHeader>
                            <CardTitle>
                                Teplota a vlhkost na stanovišti
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <EnvironmentCharts series={environment} />
                        </CardContent>
                    </Card>
                )}

                <Card>
                    <CardHeader className="flex flex-row items-center justify-between">
                        <CardTitle>Váhy (zařízení)</CardTitle>
                        <Button size="sm" variant="outline" asChild>
                            <Link
                                href={ingestLog.url({
                                    query: { hive: hive.id },
                                })}
                            >
                                Log měření
                            </Link>
                        </Button>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        {newKey && <NewKey newKey={newKey} />}

                        <table className="w-full text-sm">
                            <thead className="text-left text-muted-foreground">
                                <tr>
                                    <th className="py-2">Název</th>
                                    <th>Klíč / brána</th>
                                    <th>Naposledy vidět</th>
                                    <th />
                                </tr>
                            </thead>
                            <tbody>
                                {devices.map((d) => (
                                    <tr key={d.id} className="border-t">
                                        <td className="py-2 font-medium">
                                            {d.name}{' '}
                                            {!d.active && (
                                                <Badge variant="secondary">
                                                    vypnuto
                                                </Badge>
                                            )}
                                            {d.silent && (
                                                <Badge variant="destructive">
                                                    bez signálu
                                                </Badge>
                                            )}
                                        </td>
                                        <td className="font-mono">
                                            {d.gateway ? (
                                                <Link
                                                    href={showGateway(
                                                        d.gateway.id,
                                                    )}
                                                    className="font-sans underline underline-offset-4"
                                                >
                                                    {d.gateway.name}, kanál{' '}
                                                    {d.channel}
                                                </Link>
                                            ) : (
                                                `${d.api_key_hint}…`
                                            )}
                                        </td>
                                        <td>{dateTime(d.last_seen_at)}</td>
                                        <td className="space-x-2 text-right">
                                            {canDevices && (
                                                <>
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() =>
                                                            router.patch(
                                                                updateDevice.url(
                                                                    d.id,
                                                                ),
                                                                {
                                                                    active: !d.active,
                                                                },
                                                                {
                                                                    preserveScroll: true,
                                                                },
                                                            )
                                                        }
                                                    >
                                                        {d.active
                                                            ? 'Vypnout'
                                                            : 'Zapnout'}
                                                    </Button>
                                                    {!d.gateway && (
                                                        <Button
                                                            size="sm"
                                                            variant="outline"
                                                            onClick={() => {
                                                                if (
                                                                    confirm(
                                                                        'Vygenerovat nový klíč? Starý přestane hned platit.',
                                                                    )
                                                                ) {
                                                                    router.post(
                                                                        regenerate.url(
                                                                            d.id,
                                                                        ),
                                                                        {},
                                                                        {
                                                                            preserveScroll: true,
                                                                        },
                                                                    );
                                                                }
                                                            }}
                                                        >
                                                            Nový klíč
                                                        </Button>
                                                    )}
                                                    {moveTargets.length > 0 && (
                                                        <Button
                                                            size="sm"
                                                            variant="outline"
                                                            onClick={() =>
                                                                setMoving(d)
                                                            }
                                                        >
                                                            Přesunout
                                                        </Button>
                                                    )}
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() => {
                                                            if (
                                                                confirm(
                                                                    `Smazat váhu ${d.name} i s jejími měřeními?`,
                                                                )
                                                            ) {
                                                                router.delete(
                                                                    destroyDevice.url(
                                                                        d.id,
                                                                    ),
                                                                    {
                                                                        preserveScroll: true,
                                                                    },
                                                                );
                                                            }
                                                        }}
                                                    >
                                                        Smazat
                                                    </Button>
                                                </>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                                {devices.length === 0 && (
                                    <tr>
                                        <td
                                            className="py-2 text-muted-foreground"
                                            colSpan={4}
                                        >
                                            K úlu zatím není přiřazená žádná
                                            váha.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>

                        {canDevices && (
                            <Form
                                {...storeDevice.form(hive.id)}
                                options={{ preserveScroll: true }}
                                resetOnSuccess
                                className="flex items-end gap-3"
                            >
                                {({ processing, errors }) => (
                                    <>
                                        <div className="grid gap-2">
                                            <Label htmlFor="device-name">
                                                Přidat váhu
                                            </Label>
                                            <Input
                                                id="device-name"
                                                name="name"
                                                placeholder="Např. Váha pod úlem"
                                                required
                                            />
                                            <InputError message={errors.name} />
                                        </div>
                                        <Button disabled={processing}>
                                            Přidat
                                        </Button>
                                    </>
                                )}
                            </Form>
                        )}
                    </CardContent>
                </Card>

                {canManage && (
                    <div>
                        <Button
                            variant="outline"
                            onClick={() => {
                                if (
                                    confirm(
                                        `Smazat úl ${hive.name} včetně měření?`,
                                    )
                                ) {
                                    router.delete(destroyHive(hive.id).url);
                                }
                            }}
                        >
                            Smazat úl
                        </Button>
                    </div>
                )}
            </div>

            <DeviceMoveDialog
                device={moving}
                targets={moveTargets.filter(
                    (t) =>
                        !moving?.gateway ||
                        t.location_id === moving.gateway.location_id,
                )}
                onClose={() => setMoving(null)}
            />

            <HiveEditDialog
                hive={
                    editing
                        ? {
                              id: hive.id,
                              name: hive.name,
                              code: hive.code,
                              description: hive.description,
                              location_id: hive.location_id,
                          }
                        : null
                }
                locations={locations}
                onClose={() => setEditing(false)}
            />
        </>
    );
}

HiveShow.layout = {
    breadcrumbs: [{ title: 'Úly', href: index() }],
};
