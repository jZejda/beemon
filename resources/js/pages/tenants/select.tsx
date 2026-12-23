import { Head, router, usePage } from '@inertiajs/react';
import PageHeader from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { switchMethod } from '@/routes/tenants';
import type { Auth } from '@/types';

type Props = { tenants: { id: number; name: string }[] };

export default function SelectTenant({ tenants }: Props) {
    const { auth } = usePage<{ auth: Auth }>().props;

    return (
        <>
            <Head title="Výběr včelařství" />
            <div className="mx-auto w-full max-w-xl space-y-6 p-4">
                <PageHeader
                    image="tenant-management"
                    title="Vyber včelařství"
                    description="Patříš do více včelařství. Vyber, ve kterém chceš teď pracovat."
                />

                {tenants.length === 0 && (
                    <p className="text-sm text-muted-foreground">
                        Zatím nejsi členem žádného včelařství. Požádej správce,
                        aby tě pozval
                        {auth.is_super_admin
                            ? ', nebo si nějaké založ ve správě platformy.'
                            : '.'}
                    </p>
                )}

                <div className="grid gap-3">
                    {tenants.map((tenant) => (
                        <Card key={tenant.id}>
                            <CardContent className="flex items-center justify-between">
                                <span className="font-medium">
                                    {tenant.name}
                                </span>
                                <Button
                                    onClick={() =>
                                        router.post(switchMethod.url(), {
                                            tenant_id: tenant.id,
                                        })
                                    }
                                >
                                    Vstoupit
                                </Button>
                            </CardContent>
                        </Card>
                    ))}
                </div>
            </div>
        </>
    );
}
