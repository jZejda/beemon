import { Form, Head, router, usePage } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { destroy, index, store } from '@/routes/locations';
import type { Auth } from '@/types';

type LocationRow = {
    id: number;
    name: string;
    note: string | null;
    latitude: string | null;
    longitude: string | null;
    hives_count: number;
};

export default function Locations({ locations }: { locations: LocationRow[] }) {
    const { auth, errors } = usePage<{ auth: Auth; errors: Record<string, string> }>().props;
    const canManage = auth.can.includes('locations.manage');

    return (
        <>
            <Head title="Stanoviště" />
            <div className="space-y-8 p-4">
                <Heading title="Stanoviště" description="Místa, kde stojí úly." />

                {canManage && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Nové stanoviště</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <Form
                                {...store.form()}
                                options={{ preserveScroll: true }}
                                resetOnSuccess
                                className="grid gap-4 md:grid-cols-5 md:items-end"
                            >
                                {({ processing, errors }) => (
                                    <>
                                        <div className="grid gap-2 md:col-span-2">
                                            <Label htmlFor="name">Název</Label>
                                            <Input id="name" name="name" required />
                                            <InputError message={errors.name} />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="latitude">Šířka</Label>
                                            <Input id="latitude" name="latitude" inputMode="decimal" placeholder="49.1951" />
                                            <InputError message={errors.latitude} />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="longitude">Délka</Label>
                                            <Input id="longitude" name="longitude" inputMode="decimal" placeholder="16.6068" />
                                            <InputError message={errors.longitude} />
                                        </div>
                                        <Button disabled={processing}>Přidat</Button>
                                    </>
                                )}
                            </Form>
                        </CardContent>
                    </Card>
                )}

                <InputError message={errors.location} />

                <div className="overflow-hidden rounded-xl border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left">
                            <tr>
                                <th className="p-3">Název</th>
                                <th className="p-3">Úlů</th>
                                <th className="p-3">Poloha</th>
                                <th className="p-3" />
                            </tr>
                        </thead>
                        <tbody>
                            {locations.map((l) => (
                                <tr key={l.id} className="border-t">
                                    <td className="p-3 font-medium">{l.name}</td>
                                    <td className="p-3">{l.hives_count}</td>
                                    <td className="p-3">
                                        {l.latitude && l.longitude ? (
                                            <a
                                                className="underline"
                                                target="_blank"
                                                rel="noreferrer"
                                                href={`https://mapy.cz/zakladni?q=${l.latitude},${l.longitude}`}
                                            >
                                                {Number(l.latitude).toFixed(4)}, {Number(l.longitude).toFixed(4)}
                                            </a>
                                        ) : (
                                            '—'
                                        )}
                                    </td>
                                    <td className="p-3 text-right">
                                        {canManage && (
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                onClick={() => {
                                                    if (confirm(`Smazat stanoviště ${l.name}?`)) {
                                                        router.delete(destroy.url(l.id), { preserveScroll: true });
                                                    }
                                                }}
                                            >
                                                Smazat
                                            </Button>
                                        )}
                                    </td>
                                </tr>
                            ))}
                            {locations.length === 0 && (
                                <tr>
                                    <td className="p-3 text-muted-foreground" colSpan={4}>
                                        Zatím žádné stanoviště.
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

Locations.layout = {
    breadcrumbs: [{ title: 'Stanoviště', href: index() }],
};
