import { Form, Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { DeviceMoveDialog } from '@/components/device-move-dialog';
import { EnvironmentCharts } from '@/components/environment-charts';
import type { EnvironmentSeries } from '@/components/environment-charts';
import InputError from '@/components/input-error';
import { NewKey } from '@/components/new-key';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dateTime, environment, kg } from '@/lib/format';
import type { GatewaySummary } from '@/pages/gateways/index';
import {
    destroy as destroyDevice,
    update as updateDevice,
} from '@/routes/devices';
import { destroy, index, regenerate, show, update } from '@/routes/gateways';
import { store as storeChannel } from '@/routes/gateways/channels';
import { show as showHive } from '@/routes/hives';
import { index as ingestLog } from '@/routes/ingest-log';
import type { Auth } from '@/types';
import PageHeader from '@/components/page-header';

type Channel = {
    id: number;
    name: string;
    channel: string;
    active: boolean;
    silent: boolean;
    last_seen_at: string | null;
    hive: { id: number; name: string | null };
    weight_g: number | null;
    other_location: string | null;
};

type Props = {
    gateway: GatewaySummary;
    channels: Channel[];
    hives: { id: number; name: string; code: string | null }[];
    unknownChannels: { channel: string; seen_at: string }[];
    locations: { id: number; name: string }[];
    range: '24h' | '7d' | '30d';
    environment: EnvironmentSeries[];
    newKey: { device: string; key: string } | null;
};

const ranges: { value: Props['range']; label: string }[] = [
    { value: '24h', label: '24 hodin' },
    { value: '7d', label: '7 dní' },
    { value: '30d', label: '30 dní' },
];

const selectClass =
    'h-9 rounded-md border border-input bg-background px-3 text-sm';

export default function GatewayShow({
    gateway,
    channels,
    hives,
    unknownChannels,
    locations,
    range,
    environment: series,
    newKey,
}: Props) {
    const { auth, errors } = usePage<{
        auth: Auth;
        errors: Record<string, string>;
    }>().props;
    const canManage = auth.can.includes('devices.manage');
    const [moving, setMoving] = useState<Channel | null>(null);
    // Kanál předvyplněný z nabídky nepřiřazených.
    const [channel, setChannel] = useState('');
    const targets = hives
        .filter((h) => h.id !== moving?.hive.id)
        .map((h) => ({ ...h, location: null }));

    return (
        <>
            <Head title={gateway.name} />
            <div className="space-y-8 p-4">
                <PageHeader
                    image="gateways"
                    title={gateway.name}
                    description={
                        <>
                            Stanoviště: {gateway.location} · klíč{' '}
                            <span className="font-mono">
                                {gateway.api_key_hint}…
                            </span>{' '}
                            · naposledy vidět {dateTime(gateway.last_seen_at)}
                            {gateway.battery_v != null &&
                                ` · baterie ${Number(gateway.battery_v)} V`}
                        </>
                    }
                    actions={
                        <Button variant="outline" asChild>
                            <Link
                                href={ingestLog.url({
                                    query: { gateway: gateway.id },
                                })}
                            >
                                Log měření
                            </Link>
                        </Button>
                    }
                >
                    {(!gateway.active || gateway.silent) && (
                        <div className="flex gap-2">
                            {!gateway.active && (
                                <Badge variant="secondary">vypnuto</Badge>
                            )}
                            {gateway.silent && (
                                <Badge variant="destructive">bez signálu</Badge>
                            )}
                        </div>
                    )}
                </PageHeader>

                {newKey && <NewKey newKey={newKey} />}
                <InputError message={errors.gateway} />

                <Card>
                    <CardHeader>
                        <CardTitle>Váhy na kanálech</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        {unknownChannels.length > 0 && (
                            <div className="flex flex-wrap items-center gap-2 rounded-lg border border-dashed p-3 text-sm">
                                <span>
                                    Brána posílá data z kanálů bez úlu (zatím se
                                    neukládají):
                                </span>
                                {unknownChannels.map((u) => (
                                    <Button
                                        key={u.channel}
                                        size="sm"
                                        variant="outline"
                                        title={dateTime(u.seen_at)}
                                        disabled={!canManage}
                                        onClick={() => setChannel(u.channel)}
                                    >
                                        kanál {u.channel}
                                    </Button>
                                ))}
                            </div>
                        )}

                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead className="text-left text-muted-foreground">
                                    <tr>
                                        <th className="py-2">Kanál</th>
                                        <th>Úl</th>
                                        <th>Váha</th>
                                        <th>Naposledy</th>
                                        <th />
                                    </tr>
                                </thead>
                                <tbody>
                                    {channels.map((c) => (
                                        <tr key={c.id} className="border-t">
                                            <td className="py-2 font-mono">
                                                {c.channel}
                                            </td>
                                            <td className="space-x-2">
                                                <Link
                                                    href={showHive(c.hive.id)}
                                                    className="underline-offset-4 hover:underline"
                                                >
                                                    {c.hive.name}
                                                </Link>
                                                {!c.active && (
                                                    <Badge variant="secondary">
                                                        vypnuto
                                                    </Badge>
                                                )}
                                                {c.silent && (
                                                    <Badge variant="destructive">
                                                        bez signálu
                                                    </Badge>
                                                )}
                                                {c.other_location && (
                                                    <Badge variant="destructive">
                                                        úl je na stanovišti{' '}
                                                        {c.other_location}
                                                    </Badge>
                                                )}
                                            </td>
                                            <td>{kg(c.weight_g)}</td>
                                            <td>{dateTime(c.last_seen_at)}</td>
                                            <td className="space-x-2 text-right whitespace-nowrap">
                                                {canManage && (
                                                    <>
                                                        <Button
                                                            size="sm"
                                                            variant="outline"
                                                            onClick={() =>
                                                                router.patch(
                                                                    updateDevice.url(
                                                                        c.id,
                                                                    ),
                                                                    {
                                                                        active: !c.active,
                                                                    },
                                                                    {
                                                                        preserveScroll: true,
                                                                    },
                                                                )
                                                            }
                                                        >
                                                            {c.active
                                                                ? 'Vypnout'
                                                                : 'Zapnout'}
                                                        </Button>
                                                        <Button
                                                            size="sm"
                                                            variant="outline"
                                                            onClick={() =>
                                                                setMoving(c)
                                                            }
                                                        >
                                                            Přesunout
                                                        </Button>
                                                        <Button
                                                            size="sm"
                                                            variant="outline"
                                                            onClick={() => {
                                                                if (
                                                                    confirm(
                                                                        `Odebrat kanál ${c.channel} i s jeho měřeními?`,
                                                                    )
                                                                ) {
                                                                    router.delete(
                                                                        destroyDevice.url(
                                                                            c.id,
                                                                        ),
                                                                        {
                                                                            preserveScroll: true,
                                                                        },
                                                                    );
                                                                }
                                                            }}
                                                        >
                                                            Odebrat
                                                        </Button>
                                                    </>
                                                )}
                                            </td>
                                        </tr>
                                    ))}
                                    {channels.length === 0 && (
                                        <tr>
                                            <td
                                                className="py-2 text-muted-foreground"
                                                colSpan={5}
                                            >
                                                Zatím žádná váha.
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>

                        {canManage &&
                            (hives.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    Na tomto stanovišti nejsou žádné úly.
                                </p>
                            ) : (
                                <Form
                                    {...storeChannel.form(gateway.id)}
                                    options={{ preserveScroll: true }}
                                    onSuccess={() => setChannel('')}
                                    resetOnSuccess
                                    className="flex flex-wrap items-end gap-3"
                                >
                                    {({ processing, errors }) => (
                                        <>
                                            <div className="grid gap-2">
                                                <Label htmlFor="channel">
                                                    Kanál
                                                </Label>
                                                <Input
                                                    id="channel"
                                                    name="channel"
                                                    className="w-24"
                                                    value={channel}
                                                    onChange={(e) =>
                                                        setChannel(
                                                            e.target.value,
                                                        )
                                                    }
                                                    required
                                                />
                                                <InputError
                                                    message={errors.channel}
                                                />
                                            </div>
                                            <div className="grid gap-2">
                                                <Label htmlFor="hive_id">
                                                    Úl
                                                </Label>
                                                <select
                                                    id="hive_id"
                                                    name="hive_id"
                                                    required
                                                    defaultValue=""
                                                    className={selectClass}
                                                >
                                                    <option value="" disabled>
                                                        Vyber úl
                                                    </option>
                                                    {hives.map((h) => (
                                                        <option
                                                            key={h.id}
                                                            value={h.id}
                                                        >
                                                            {[h.name, h.code]
                                                                .filter(Boolean)
                                                                .join(' · ')}
                                                        </option>
                                                    ))}
                                                </select>
                                                <InputError
                                                    message={errors.hive_id}
                                                />
                                            </div>
                                            <Button disabled={processing}>
                                                Přiřadit kanál
                                            </Button>
                                        </>
                                    )}
                                </Form>
                            ))}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader className="flex flex-row items-center justify-between">
                        <CardTitle>
                            Teplota a vlhkost{' '}
                            <span className="text-sm font-normal text-muted-foreground">
                                {environment(
                                    gateway.temperature_c,
                                    gateway.humidity_pct,
                                )}
                            </span>
                        </CardTitle>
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
                                        href={show.url(gateway.id, {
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
                    <CardContent>
                        <EnvironmentCharts series={series} />
                    </CardContent>
                </Card>

                {canManage && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Nastavení brány</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <Form
                                {...update.form(gateway.id)}
                                options={{ preserveScroll: true }}
                                className="flex flex-wrap items-end gap-3"
                            >
                                {({ processing, errors }) => (
                                    <>
                                        <div className="grid gap-2">
                                            <Label htmlFor="name">Název</Label>
                                            <Input
                                                id="name"
                                                name="name"
                                                defaultValue={gateway.name}
                                                required
                                            />
                                            <InputError message={errors.name} />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="location_id">
                                                Stanoviště
                                            </Label>
                                            <select
                                                id="location_id"
                                                name="location_id"
                                                defaultValue={
                                                    gateway.location_id
                                                }
                                                className={selectClass}
                                            >
                                                {locations.map((l) => (
                                                    <option
                                                        key={l.id}
                                                        value={l.id}
                                                    >
                                                        {l.name}
                                                    </option>
                                                ))}
                                            </select>
                                            <InputError
                                                message={errors.location_id}
                                            />
                                        </div>
                                        <Button disabled={processing}>
                                            Uložit
                                        </Button>
                                    </>
                                )}
                            </Form>

                            <div className="flex flex-wrap gap-2">
                                <Button
                                    variant="outline"
                                    onClick={() =>
                                        router.patch(
                                            update.url(gateway.id),
                                            { active: !gateway.active },
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    {gateway.active
                                        ? 'Vypnout bránu'
                                        : 'Zapnout bránu'}
                                </Button>
                                <Button
                                    variant="outline"
                                    onClick={() => {
                                        if (
                                            confirm(
                                                'Vygenerovat nový klíč? Starý přestane hned platit.',
                                            )
                                        ) {
                                            router.post(
                                                regenerate.url(gateway.id),
                                            );
                                        }
                                    }}
                                >
                                    Nový klíč
                                </Button>
                                <Button
                                    variant="outline"
                                    onClick={() => {
                                        if (
                                            confirm(
                                                `Smazat bránu ${gateway.name}?`,
                                            )
                                        ) {
                                            router.delete(
                                                destroy.url(gateway.id),
                                            );
                                        }
                                    }}
                                >
                                    Smazat bránu
                                </Button>
                            </div>
                        </CardContent>
                    </Card>
                )}
            </div>

            <DeviceMoveDialog
                device={moving}
                targets={targets}
                onClose={() => setMoving(null)}
            />
        </>
    );
}

GatewayShow.layout = {
    breadcrumbs: [{ title: 'Brány', href: index() }],
};
