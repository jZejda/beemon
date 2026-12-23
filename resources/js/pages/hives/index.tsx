import { Form, Head, Link, usePage } from '@inertiajs/react';
import { useState } from 'react';
import PageHeader from '@/components/page-header';
import { HiveEditDialog } from '@/components/hive-edit-dialog';
import { HiveTable } from '@/components/hive-table';
import type { HiveRow } from '@/components/hive-table';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { compare, index, labels, store } from '@/routes/hives';
import type { Auth } from '@/types';

type Props = { hives: HiveRow[]; locations: { id: number; name: string }[] };

export default function Hives({ hives, locations }: Props) {
    const { auth } = usePage<{ auth: Auth }>().props;
    const canManage = auth.can.includes('hives.manage');
    const [editing, setEditing] = useState<HiveRow | null>(null);

    return (
        <>
            <Head title="Úly" />
            <div className="space-y-8 p-4">
                <PageHeader
                    image="hive-management"
                    title="Úly"
                    description="Seznam úlů s poslední váhou. Úl tu přidáš nebo upravíš, vytiskneš štítky s QR kódem a porovnáš váhy více úlů."
                    actions={
                        <>
                            <div className="flex gap-2">
                                {hives.length > 0 && (
                                    <Button variant="outline" asChild>
                                        <Link href={labels()}>Štítky s QR</Link>
                                    </Button>
                                )}
                                {hives.length > 1 && (
                                    <Button variant="outline" asChild>
                                        <Link href={compare()}>
                                            Porovnat úly
                                        </Link>
                                    </Button>
                                )}
                            </div>
                        </>
                    }
                />

                {canManage && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Nový úl</CardTitle>
                        </CardHeader>
                        <CardContent>
                            {locations.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    Nejdřív přidej stanoviště.
                                </p>
                            ) : (
                                <Form
                                    {...store.form()}
                                    options={{ preserveScroll: true }}
                                    resetOnSuccess
                                    className="grid gap-4 md:grid-cols-5 md:items-end"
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
                                                <Label htmlFor="code">
                                                    Označení
                                                </Label>
                                                <Input
                                                    id="code"
                                                    name="code"
                                                    placeholder="A-12"
                                                />
                                                <InputError
                                                    message={errors.code}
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

                <HiveTable
                    hives={hives}
                    onEdit={canManage ? setEditing : undefined}
                />
                <HiveEditDialog
                    hive={editing}
                    locations={locations}
                    onClose={() => setEditing(null)}
                />
            </div>
        </>
    );
}

Hives.layout = {
    breadcrumbs: [{ title: 'Úly', href: index() }],
};
