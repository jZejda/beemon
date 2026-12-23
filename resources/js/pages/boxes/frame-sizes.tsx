import { Form, Head, router, usePage } from '@inertiajs/react';
import PageHeader from '@/components/page-header';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index as boxesIndex } from '@/routes/boxes';
import { destroy, favorite, index, store } from '@/routes/frame-sizes';
import type { Auth } from '@/types';

type Size = {
    code: string;
    label: string;
    favorite: boolean;
    custom_id: number | null;
};

export default function FrameSizes({ sizes }: { sizes: Size[] }) {
    const { auth, errors } = usePage<{
        auth: Auth;
        errors: Record<string, string>;
    }>().props;
    const canManage = auth.can.includes('hives.manage');

    return (
        <>
            <Head title="Rámkové míry" />
            <div className="max-w-2xl space-y-6 p-4">
                <PageHeader
                    image="frame-management"
                    title="Rámkové míry"
                    description="Míry rámků, které ve včelařství používáš. Zaškrtnuté se u nástavků nabízejí jako první, chybějící si přidáš jako vlastní."
                />

                {canManage && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Vlastní míra</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <Form
                                {...store.form()}
                                options={{ preserveScroll: true }}
                                resetOnSuccess
                                className="flex flex-wrap items-end gap-3"
                            >
                                {({ processing, errors }) => (
                                    <>
                                        <div className="grid gap-1">
                                            <Label htmlFor="name">Název</Label>
                                            <Input
                                                id="name"
                                                name="name"
                                                required
                                            />
                                            <InputError message={errors.name} />
                                        </div>
                                        <div className="grid gap-1">
                                            <Label htmlFor="width">
                                                Šířka (cm)
                                            </Label>
                                            <Input
                                                id="width"
                                                name="width"
                                                type="number"
                                                step="0.1"
                                                className="w-24"
                                                required
                                            />
                                            <InputError
                                                message={errors.width}
                                            />
                                        </div>
                                        <div className="grid gap-1">
                                            <Label htmlFor="height">
                                                Výška (cm)
                                            </Label>
                                            <Input
                                                id="height"
                                                name="height"
                                                type="number"
                                                step="0.1"
                                                className="w-24"
                                                required
                                            />
                                            <InputError
                                                message={errors.height}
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

                <InputError message={errors.frame_size} />

                <ul className="divide-y rounded-xl border">
                    {sizes.map((s) => (
                        <li
                            key={s.code}
                            className="flex items-center gap-3 px-3 py-2 text-sm"
                        >
                            <label className="flex flex-1 cursor-pointer items-center gap-3">
                                <input
                                    type="checkbox"
                                    className="size-4"
                                    checked={s.favorite}
                                    disabled={!canManage}
                                    onChange={(e) =>
                                        router.post(
                                            favorite.url(),
                                            {
                                                code: s.code,
                                                favorite: e.target.checked,
                                            },
                                            { preserveScroll: true },
                                        )
                                    }
                                />
                                <span>{s.label}</span>
                                {s.custom_id && (
                                    <span className="text-xs text-muted-foreground">
                                        vlastní
                                    </span>
                                )}
                            </label>
                            {canManage && s.custom_id && (
                                <Button
                                    size="sm"
                                    variant="ghost"
                                    onClick={() => {
                                        if (
                                            confirm(`Smazat míru ${s.label}?`)
                                        ) {
                                            router.delete(
                                                destroy.url(
                                                    s.custom_id as number,
                                                ),
                                                { preserveScroll: true },
                                            );
                                        }
                                    }}
                                >
                                    Smazat
                                </Button>
                            )}
                        </li>
                    ))}
                </ul>
            </div>
        </>
    );
}

FrameSizes.layout = {
    breadcrumbs: [
        { title: 'Nástavky', href: boxesIndex() },
        { title: 'Rámkové míry', href: index() },
    ],
};
