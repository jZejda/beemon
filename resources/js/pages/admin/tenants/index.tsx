import { Form, Head, router } from '@inertiajs/react';
import PageHeader from '@/components/page-header';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { enter, index, store } from '@/routes/admin/tenants';

type TenantRow = {
    id: number;
    name: string;
    slug: string;
    users_count: number;
    created_at: string | null;
};

export default function Tenants({ tenants }: { tenants: TenantRow[] }) {
    return (
        <>
            <Head title="Včelařství" />
            <div className="space-y-8 p-4">
                <PageHeader
                    image="tenant-management"
                    title="Včelařství"
                    description="Správa platformy: zakládání včelařství a jejich vlastníků. Tuto stránku vidí jen správce aplikace."
                />

                <Card>
                    <CardHeader>
                        <CardTitle>Nové včelařství</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <Form
                            {...store.form()}
                            options={{ preserveScroll: true }}
                            resetOnSuccess
                            className="grid gap-4 md:grid-cols-4 md:items-end"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid gap-2">
                                        <Label htmlFor="name">Název</Label>
                                        <Input id="name" name="name" required />
                                        <InputError message={errors.name} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="owner_email">
                                            E-mail vlastníka
                                        </Label>
                                        <Input
                                            id="owner_email"
                                            name="owner_email"
                                            type="email"
                                            required
                                        />
                                        <InputError
                                            message={errors.owner_email}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="owner_name">
                                            Jméno vlastníka
                                        </Label>
                                        <Input
                                            id="owner_name"
                                            name="owner_name"
                                        />
                                        <InputError
                                            message={errors.owner_name}
                                        />
                                    </div>
                                    <Button disabled={processing}>
                                        Založit
                                    </Button>
                                </>
                            )}
                        </Form>
                        <p className="mt-3 text-sm text-muted-foreground">
                            Vlastník dostane e-mail s odkazem pro nastavení
                            hesla.
                        </p>
                    </CardContent>
                </Card>

                <div className="overflow-hidden rounded-xl border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left">
                            <tr>
                                <th className="p-3">Název</th>
                                <th className="p-3">Členů</th>
                                <th className="p-3">Založeno</th>
                                <th className="p-3" />
                            </tr>
                        </thead>
                        <tbody>
                            {tenants.map((t) => (
                                <tr key={t.id} className="border-t">
                                    <td className="p-3 font-medium">
                                        {t.name}
                                    </td>
                                    <td className="p-3">{t.users_count}</td>
                                    <td className="p-3">{t.created_at}</td>
                                    <td className="p-3 text-right">
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            onClick={() =>
                                                router.post(enter.url(t.id))
                                            }
                                        >
                                            Vstoupit
                                        </Button>
                                    </td>
                                </tr>
                            ))}
                            {tenants.length === 0 && (
                                <tr>
                                    <td
                                        className="p-3 text-muted-foreground"
                                        colSpan={4}
                                    >
                                        Zatím žádné včelařství.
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

Tenants.layout = {
    breadcrumbs: [{ title: 'Včelařství', href: index() }],
};
