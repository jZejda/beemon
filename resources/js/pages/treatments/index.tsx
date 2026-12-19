import { Form, Head, router, usePage } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { TargetFields } from '@/components/target-fields';
import type { LocationWithHives } from '@/components/target-fields';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { destroy, index, store } from '@/routes/treatments';
import type { Auth } from '@/types';

type Row = {
    id: number;
    treated_on: string;
    product: string;
    location: string | null;
    hive: string | null;
    note: string | null;
};

export default function Treatments({
    treatments,
    locations,
}: {
    treatments: Row[];
    locations: LocationWithHives[];
}) {
    const { auth } = usePage<{ auth: Auth }>().props;
    const canManage = auth.can.includes('treatments.manage');

    return (
        <>
            <Head title="Ošetření" />
            <div className="space-y-8 p-4">
                <Heading
                    title="Ošetření"
                    description="Léčení, krmení a další zásahy u včel. Jde zadávat i přes AI (MCP)."
                />

                {canManage && locations.length > 0 && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Zapsat ošetření</CardTitle>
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
                                            <Label htmlFor="product">
                                                Přípravek / druh ošetření
                                            </Label>
                                            <Input
                                                id="product"
                                                name="product"
                                                required
                                            />
                                            <InputError
                                                message={errors.product}
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="treated_on">
                                                Datum
                                            </Label>
                                            <Input
                                                id="treated_on"
                                                name="treated_on"
                                                type="date"
                                                defaultValue={new Date()
                                                    .toISOString()
                                                    .slice(0, 10)}
                                            />
                                            <InputError
                                                message={errors.treated_on}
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
                                <th className="p-3">Ošetření</th>
                                <th className="p-3">Kde</th>
                                <th className="p-3">Poznámka</th>
                                <th className="p-3" />
                            </tr>
                        </thead>
                        <tbody>
                            {treatments.map((t) => (
                                <tr key={t.id} className="border-t">
                                    <td className="p-3">
                                        {new Date(
                                            t.treated_on,
                                        ).toLocaleDateString('cs-CZ')}
                                    </td>
                                    <td className="p-3 font-medium">
                                        {t.product}
                                    </td>
                                    <td className="p-3">
                                        {t.location}
                                        {t.hive
                                            ? ` / ${t.hive}`
                                            : ' (celé stanoviště)'}
                                    </td>
                                    <td className="p-3">{t.note ?? ''}</td>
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
                                                            destroy.url(t.id),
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
                            {treatments.length === 0 && (
                                <tr>
                                    <td
                                        className="p-3 text-muted-foreground"
                                        colSpan={5}
                                    >
                                        Zatím žádná ošetření.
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

Treatments.layout = {
    breadcrumbs: [{ title: 'Ošetření', href: index() }],
};
