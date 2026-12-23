import { Form, Head, Link, usePage } from '@inertiajs/react';
import PageHeader from '@/components/page-header';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dateTime, environment } from '@/lib/format';
import { index, show, store } from '@/routes/gateways';
import { index as ingestLog } from '@/routes/ingest-log';
import type { Auth } from '@/types';

export type GatewaySummary = {
    id: number;
    name: string;
    location_id: number;
    location: string | null;
    api_key_hint: string;
    active: boolean;
    silent: boolean;
    last_seen_at: string | null;
    scales: number;
    temperature_c: string | null;
    humidity_pct: string | null;
    battery_v: string | null;
};

type Props = {
    gateways: GatewaySummary[];
    locations: { id: number; name: string }[];
};

export default function Gateways({ gateways, locations }: Props) {
    const { auth } = usePage<{ auth: Auth }>().props;
    const canManage = auth.can.includes('devices.manage');

    return (
        <>
            <Head title="Brány" />
            <div className="space-y-8 p-4">
                <PageHeader
                    image="gateways"
                    title="Brány"
                    description="Jednotky na stanovištích, které posílají váhy více úlů a teplotu s vlhkostí. Tady kanály přiřadíš k úlům a uvidíš, kdy se brány naposledy ozvaly."
                    actions={
                        <>
                            <Button variant="outline" asChild>
                                <Link href={ingestLog()}>Log měření</Link>
                            </Button>
                        </>
                    }
                />

                {canManage && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Nová brána</CardTitle>
                        </CardHeader>
                        <CardContent>
                            {locations.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    Nejdřív přidej stanoviště.
                                </p>
                            ) : (
                                <Form
                                    {...store.form()}
                                    className="grid gap-4 md:grid-cols-3 md:items-end"
                                >
                                    {({ processing, errors }) => (
                                        <>
                                            <div className="grid gap-2">
                                                <Label htmlFor="name">
                                                    Název
                                                </Label>
                                                <Input
                                                    id="name"
                                                    name="name"
                                                    required
                                                />
                                                <InputError
                                                    message={errors.name}
                                                />
                                            </div>
                                            <div className="grid gap-2">
                                                <Label htmlFor="location_id">
                                                    Stanoviště
                                                </Label>
                                                <select
                                                    id="location_id"
                                                    name="location_id"
                                                    className="h-9 rounded-md border border-input bg-background px-3 text-sm"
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
                                                Přidat
                                            </Button>
                                        </>
                                    )}
                                </Form>
                            )}
                        </CardContent>
                    </Card>
                )}

                <div className="overflow-x-auto rounded-xl border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left">
                            <tr>
                                <th className="p-3">Brána</th>
                                <th className="p-3">Stanoviště</th>
                                <th className="p-3">Vah</th>
                                <th className="p-3">Teplota a vlhkost</th>
                                <th className="p-3">Naposledy vidět</th>
                            </tr>
                        </thead>
                        <tbody>
                            {gateways.map((g) => (
                                <tr key={g.id} className="border-t">
                                    <td className="space-x-2 p-3 font-medium">
                                        <Link
                                            href={show(g.id)}
                                            className="underline-offset-4 hover:underline"
                                        >
                                            {g.name}
                                        </Link>
                                        {!g.active && (
                                            <Badge variant="secondary">
                                                vypnuto
                                            </Badge>
                                        )}
                                        {g.silent && (
                                            <Badge variant="destructive">
                                                bez signálu
                                            </Badge>
                                        )}
                                    </td>
                                    <td className="p-3">{g.location}</td>
                                    <td className="p-3">{g.scales}</td>
                                    <td className="p-3">
                                        {environment(
                                            g.temperature_c,
                                            g.humidity_pct,
                                        )}
                                    </td>
                                    <td className="p-3">
                                        {dateTime(g.last_seen_at)}
                                    </td>
                                </tr>
                            ))}
                            {gateways.length === 0 && (
                                <tr>
                                    <td
                                        className="p-3 text-muted-foreground"
                                        colSpan={5}
                                    >
                                        Zatím žádná brána.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
            </div>
        </>
    );
}

Gateways.layout = {
    breadcrumbs: [{ title: 'Brány', href: index() }],
};
