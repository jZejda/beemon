import { Form, Head, Link, usePage } from '@inertiajs/react';
import { useState } from 'react';
import Heading from '@/components/heading';
import { HiveEditDialog } from '@/components/hive-edit-dialog';
import { HiveTable } from '@/components/hive-table';
import type { HiveRow } from '@/components/hive-table';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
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
                <div className="flex items-start justify-between gap-4">
                    <Heading
                        title="Úly"
                        description="Přehled úlů a jejich poslední váhy."
                    />
                    <div className="flex gap-2">
                        {hives.length > 0 && (
                            <Button variant="outline" asChild>
                                <Link href={labels()}>Štítky s QR</Link>
                            </Button>
                        )}
                        {hives.length > 1 && (
                            <Button variant="outline" asChild>
                                <Link href={compare()}>Porovnat úly</Link>
                            </Button>
                        )}
                    </div>
                </div>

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
                                                <Label>Stanoviště</Label>
                                                <Select
                                                    name="location_id"
                                                    defaultValue={String(
                                                        locations[0].id,
                                                    )}
                                                >
                                                    <SelectTrigger>
                                                        <SelectValue />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        {locations.map((l) => (
                                                            <SelectItem
                                                                key={l.id}
                                                                value={String(
                                                                    l.id,
                                                                )}
                                                            >
                                                                {l.name}
                                                            </SelectItem>
                                                        ))}
                                                    </SelectContent>
                                                </Select>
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
