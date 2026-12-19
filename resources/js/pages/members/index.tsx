import { Form, Head, router, usePage } from '@inertiajs/react';
import Heading from '@/components/heading';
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
import { destroy, index, store, update } from '@/routes/members';
import type { Auth } from '@/types';

type Member = { id: number; name: string; email: string; role: string | null };
type Role = { value: string; label: string };

export default function Members({
    members,
    roles,
}: {
    members: Member[];
    roles: Role[];
}) {
    const { auth } = usePage<{ auth: Auth }>().props;
    const canManage = auth.can.includes('members.manage');
    const errors = usePage().props.errors as Record<string, string>;

    return (
        <>
            <Head title="Členové" />
            <div className="space-y-8 p-4">
                <Heading
                    title="Členové včelařství"
                    description="Kdo se sem může přihlásit a co smí."
                />

                {canManage && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Pozvat člena</CardTitle>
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
                                            <Label htmlFor="email">
                                                E-mail
                                            </Label>
                                            <Input
                                                id="email"
                                                name="email"
                                                type="email"
                                                required
                                            />
                                            <InputError
                                                message={errors.email}
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="name">
                                                Jméno (u nového účtu)
                                            </Label>
                                            <Input id="name" name="name" />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label>Role</Label>
                                            <Select
                                                name="role"
                                                defaultValue="beekeeper"
                                            >
                                                <SelectTrigger>
                                                    <SelectValue />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    {roles.map((r) => (
                                                        <SelectItem
                                                            key={r.value}
                                                            value={r.value}
                                                        >
                                                            {r.label}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                            <InputError message={errors.role} />
                                        </div>
                                        <Button disabled={processing}>
                                            Pozvat
                                        </Button>
                                    </>
                                )}
                            </Form>
                        </CardContent>
                    </Card>
                )}

                <InputError message={errors.role ?? errors.member} />

                <div className="overflow-hidden rounded-xl border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left">
                            <tr>
                                <th className="p-3">Jméno</th>
                                <th className="p-3">E-mail</th>
                                <th className="p-3">Role</th>
                                <th className="p-3" />
                            </tr>
                        </thead>
                        <tbody>
                            {members.map((m) => (
                                <tr key={m.id} className="border-t">
                                    <td className="p-3 font-medium">
                                        {m.name}
                                    </td>
                                    <td className="p-3">{m.email}</td>
                                    <td className="p-3">
                                        {canManage ? (
                                            <Select
                                                value={m.role ?? undefined}
                                                onValueChange={(role) =>
                                                    router.patch(
                                                        update.url(m.id),
                                                        { role },
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                            >
                                                <SelectTrigger className="w-40">
                                                    <SelectValue />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    {roles.map((r) => (
                                                        <SelectItem
                                                            key={r.value}
                                                            value={r.value}
                                                        >
                                                            {r.label}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                        ) : (
                                            (roles.find(
                                                (r) => r.value === m.role,
                                            )?.label ?? '—')
                                        )}
                                    </td>
                                    <td className="p-3 text-right">
                                        {canManage && (
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                onClick={() => {
                                                    if (
                                                        confirm(
                                                            `Odebrat ${m.name}?`,
                                                        )
                                                    ) {
                                                        router.delete(
                                                            destroy.url(m.id),
                                                            {
                                                                preserveScroll: true,
                                                            },
                                                        );
                                                    }
                                                }}
                                            >
                                                Odebrat
                                            </Button>
                                        )}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>
        </>
    );
}

Members.layout = {
    breadcrumbs: [{ title: 'Členové', href: index() }],
};
