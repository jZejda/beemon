import { Form, Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import PageHeader from '@/components/page-header';
import InputError from '@/components/input-error';
import { LocationsMap } from '@/components/locations-map';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dateTime, environment } from '@/lib/format';
import { destroy, index, store, update } from '@/routes/locations';
import type { Auth } from '@/types';

type LocationRow = {
    id: number;
    name: string;
    note: string | null;
    latitude: string | null;
    longitude: string | null;
    hives_count: number;
    environment: {
        gateway: string;
        temperature_c: string | null;
        humidity_pct: string | null;
        measured_at: string;
    }[];
};

export default function Locations({ locations }: { locations: LocationRow[] }) {
    const { auth, errors } = usePage<{
        auth: Auth;
        errors: Record<string, string>;
    }>().props;
    const canManage = auth.can.includes('locations.manage');
    const [editingId, setEditingId] = useState<number | null>(null);
    // Souřadnice nového stanoviště: vyplní se kliknutím do mapy, nebo ručně.
    const [lat, setLat] = useState('');
    const [lng, setLng] = useState('');
    const latNum = Number(lat);
    const lngNum = Number(lng);
    const picked =
        lat !== '' &&
        lng !== '' &&
        Number.isFinite(latNum) &&
        Number.isFinite(lngNum)
            ? { lat: latNum, lng: lngNum }
            : null;
    const withCoords = locations.filter(
        (l) => l.latitude && l.longitude,
    ).length;

    return (
        <>
            <Head title="Stanoviště" />
            <div className="space-y-8 p-4">
                <PageHeader
                    image="apiaries"
                    title="Stanoviště"
                    description="Místa, kde stojí úly, na mapě i v seznamu. Stanoviště tu přidáš a upravíš jeho polohu."
                />

                <div className="space-y-2">
                    <LocationsMap
                        locations={locations}
                        picked={canManage ? picked : null}
                        onPick={
                            canManage
                                ? (la, lo) => {
                                      setLat(la.toFixed(5));
                                      setLng(lo.toFixed(5));
                                  }
                                : undefined
                        }
                    />
                    <p className="text-xs text-muted-foreground">
                        {withCoords === 0
                            ? 'Žádné stanoviště zatím nemá souřadnice.'
                            : `Na mapě je ${withCoords} z ${locations.length} stanovišť.`}
                        {canManage &&
                            ' Kliknutím do mapy vyplníš souřadnice nového stanoviště.'}
                    </p>
                </div>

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
                                onSuccess={() => {
                                    setLat('');
                                    setLng('');
                                }}
                                className="grid gap-4 md:grid-cols-5 md:items-end"
                            >
                                {({ processing, errors }) => (
                                    <>
                                        <div className="grid gap-2 md:col-span-2">
                                            <Label htmlFor="name">Název</Label>
                                            <Input
                                                id="name"
                                                name="name"
                                                required
                                            />
                                            <InputError message={errors.name} />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="latitude">
                                                Šířka
                                            </Label>
                                            <Input
                                                id="latitude"
                                                name="latitude"
                                                inputMode="decimal"
                                                placeholder="49.1951"
                                                value={lat}
                                                onChange={(e) =>
                                                    setLat(e.target.value)
                                                }
                                            />
                                            <InputError
                                                message={errors.latitude}
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="longitude">
                                                Délka
                                            </Label>
                                            <Input
                                                id="longitude"
                                                name="longitude"
                                                inputMode="decimal"
                                                placeholder="16.6068"
                                                value={lng}
                                                onChange={(e) =>
                                                    setLng(e.target.value)
                                                }
                                            />
                                            <InputError
                                                message={errors.longitude}
                                            />
                                        </div>
                                        <Button disabled={processing}>
                                            Přidat
                                        </Button>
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
                                <th className="p-3">Teplota a vlhkost</th>
                                <th className="p-3" />
                            </tr>
                        </thead>
                        <tbody>
                            {locations.map((l) =>
                                editingId === l.id ? (
                                    <tr
                                        key={l.id}
                                        className="border-t bg-muted/30"
                                    >
                                        <td className="p-3" colSpan={5}>
                                            <Form
                                                {...update.form(l.id)}
                                                options={{
                                                    preserveScroll: true,
                                                }}
                                                onSuccess={() =>
                                                    setEditingId(null)
                                                }
                                                className="grid gap-3 md:grid-cols-5 md:items-end"
                                            >
                                                {({ processing, errors }) => (
                                                    <>
                                                        <div className="grid gap-1 md:col-span-2">
                                                            <Label
                                                                htmlFor={`n-${l.id}`}
                                                            >
                                                                Název
                                                            </Label>
                                                            <Input
                                                                id={`n-${l.id}`}
                                                                name="name"
                                                                defaultValue={
                                                                    l.name
                                                                }
                                                                required
                                                            />
                                                            <InputError
                                                                message={
                                                                    errors.name
                                                                }
                                                            />
                                                        </div>
                                                        <div className="grid gap-1">
                                                            <Label
                                                                htmlFor={`la-${l.id}`}
                                                            >
                                                                Šířka
                                                            </Label>
                                                            <Input
                                                                id={`la-${l.id}`}
                                                                name="latitude"
                                                                defaultValue={
                                                                    l.latitude ??
                                                                    ''
                                                                }
                                                                inputMode="decimal"
                                                            />
                                                            <InputError
                                                                message={
                                                                    errors.latitude
                                                                }
                                                            />
                                                        </div>
                                                        <div className="grid gap-1">
                                                            <Label
                                                                htmlFor={`lo-${l.id}`}
                                                            >
                                                                Délka
                                                            </Label>
                                                            <Input
                                                                id={`lo-${l.id}`}
                                                                name="longitude"
                                                                defaultValue={
                                                                    l.longitude ??
                                                                    ''
                                                                }
                                                                inputMode="decimal"
                                                            />
                                                            <InputError
                                                                message={
                                                                    errors.longitude
                                                                }
                                                            />
                                                        </div>
                                                        <div className="flex gap-2">
                                                            <Button
                                                                disabled={
                                                                    processing
                                                                }
                                                            >
                                                                Uložit
                                                            </Button>
                                                            <Button
                                                                type="button"
                                                                variant="outline"
                                                                onClick={() =>
                                                                    setEditingId(
                                                                        null,
                                                                    )
                                                                }
                                                            >
                                                                Zrušit
                                                            </Button>
                                                        </div>
                                                    </>
                                                )}
                                            </Form>
                                        </td>
                                    </tr>
                                ) : (
                                    <tr key={l.id} className="border-t">
                                        <td className="p-3 font-medium">
                                            {l.name}
                                        </td>
                                        <td className="p-3">{l.hives_count}</td>
                                        <td className="p-3">
                                            {l.latitude && l.longitude ? (
                                                <a
                                                    className="underline"
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    href={`https://mapy.cz/zakladni?q=${l.latitude},${l.longitude}`}
                                                >
                                                    {Number(l.latitude).toFixed(
                                                        4,
                                                    )}
                                                    ,{' '}
                                                    {Number(
                                                        l.longitude,
                                                    ).toFixed(4)}
                                                </a>
                                            ) : (
                                                '—'
                                            )}
                                        </td>
                                        <td className="p-3">
                                            {l.environment.length === 0
                                                ? '—'
                                                : l.environment.map((e) => (
                                                      <div
                                                          key={e.gateway}
                                                          title={dateTime(
                                                              e.measured_at,
                                                          )}
                                                      >
                                                          <span className="text-muted-foreground">
                                                              {e.gateway}:
                                                          </span>{' '}
                                                          {environment(
                                                              e.temperature_c,
                                                              e.humidity_pct,
                                                          )}
                                                      </div>
                                                  ))}
                                        </td>
                                        <td className="space-x-2 p-3 text-right">
                                            {canManage && (
                                                <>
                                                    <Button
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() =>
                                                            setEditingId(l.id)
                                                        }
                                                    >
                                                        Upravit
                                                    </Button>
                                                    <Button
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() => {
                                                            if (
                                                                confirm(
                                                                    `Smazat stanoviště ${l.name}?`,
                                                                )
                                                            ) {
                                                                router.delete(
                                                                    destroy.url(
                                                                        l.id,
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
                                ),
                            )}
                            {locations.length === 0 && (
                                <tr>
                                    <td
                                        className="p-3 text-muted-foreground"
                                        colSpan={5}
                                    >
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
