import { Form, Head, router, usePage } from '@inertiajs/react';
import PageHeader from '@/components/page-header';
import InputError from '@/components/input-error';
import { TargetFields } from '@/components/target-fields';
import type { LocationWithHives } from '@/components/target-fields';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { destroy, index, store } from '@/routes/harvests';
import type { Auth } from '@/types';

type Row = {
    id: number;
    harvested_on: string;
    amount_kg: number;
    location: string | null;
    hive: string | null;
    honey_type: string | null;
    note: string | null;
};

const nf = new Intl.NumberFormat('cs-CZ', { maximumFractionDigits: 2 });

export default function Harvests({
    harvests,
    total_this_year_kg,
    locations,
}: {
    harvests: Row[];
    total_this_year_kg: number;
    locations: LocationWithHives[];
}) {
    const { auth } = usePage<{ auth: Auth }>().props;
    const canManage = auth.can.includes('harvests.manage');

    return (
        <>
            <Head title="Med" />
            <div className="space-y-8 p-4">
                <PageHeader
                    image="honey-yield"
                    title="Vytočený med"
                    description={`Kolik medu se vytočilo, z kterého úlu a kdy. Letos celkem ${nf.format(total_this_year_kg)} kg. Zapsat jde i přes AI (MCP).`}
                />

                {canManage && locations.length > 0 && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Zapsat vytočení</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <Form
                                {...store.form()}
                                options={{ preserveScroll: true }}
                                resetOnSuccess
                                className="grid gap-4 md:grid-cols-3"
                            >
                                {({ processing, errors }) => (
                                    <>
                                        <TargetFields
                                            locations={locations}
                                            error={errors.location}
                                        />
                                        <div className="grid gap-2">
                                            <Label htmlFor="amount_kg">
                                                Množství (kg)
                                            </Label>
                                            <Input
                                                id="amount_kg"
                                                name="amount_kg"
                                                inputMode="decimal"
                                                required
                                            />
                                            <InputError
                                                message={errors.amount_kg}
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="harvested_on">
                                                Datum
                                            </Label>
                                            <Input
                                                id="harvested_on"
                                                name="harvested_on"
                                                type="date"
                                                defaultValue={new Date()
                                                    .toISOString()
                                                    .slice(0, 10)}
                                            />
                                            <InputError
                                                message={errors.harvested_on}
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="honey_type">
                                                Druh medu
                                            </Label>
                                            <Input
                                                id="honey_type"
                                                name="honey_type"
                                                placeholder="květový, lesní…"
                                            />
                                        </div>
                                        <div className="grid gap-2 md:col-span-2">
                                            <Label htmlFor="note">
                                                Poznámka
                                            </Label>
                                            <Input id="note" name="note" />
                                        </div>
                                        <div>
                                            <Button disabled={processing}>
                                                Zapsat
                                            </Button>
                                        </div>
                                    </>
                                )}
                            </Form>
                        </CardContent>
                    </Card>
                )}

                <div className="overflow-hidden rounded-xl border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left">
                            <tr>
                                <th className="p-3">Datum</th>
                                <th className="p-3">Množství</th>
                                <th className="p-3">Stanoviště / úl</th>
                                <th className="p-3">Druh</th>
                                <th className="p-3">Poznámka</th>
                                <th className="p-3" />
                            </tr>
                        </thead>
                        <tbody>
                            {harvests.map((h) => (
                                <tr key={h.id} className="border-t">
                                    <td className="p-3">
                                        {new Date(
                                            h.harvested_on,
                                        ).toLocaleDateString('cs-CZ')}
                                    </td>
                                    <td className="p-3 font-medium">
                                        {nf.format(h.amount_kg)} kg
                                    </td>
                                    <td className="p-3">
                                        {h.location}
                                        {h.hive ? ` / ${h.hive}` : ''}
                                    </td>
                                    <td className="p-3">
                                        {h.honey_type ?? '—'}
                                    </td>
                                    <td className="p-3">{h.note ?? ''}</td>
                                    <td className="p-3 text-right">
                                        {canManage && (
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                onClick={() => {
                                                    if (
                                                        confirm(
                                                            'Smazat záznam?',
                                                        )
                                                    )
                                                        router.delete(
                                                            destroy.url(h.id),
                                                            {
                                                                preserveScroll: true,
                                                            },
                                                        );
                                                }}
                                            >
                                                Smazat
                                            </Button>
                                        )}
                                    </td>
                                </tr>
                            ))}
                            {harvests.length === 0 && (
                                <tr>
                                    <td
                                        className="p-3 text-muted-foreground"
                                        colSpan={6}
                                    >
                                        Zatím žádné záznamy.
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

Harvests.layout = {
    breadcrumbs: [{ title: 'Med', href: index() }],
};
