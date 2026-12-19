import { Form, Head, router } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dateTime } from '@/lib/format';
import { destroy, index, store } from '@/routes/api-tokens';

type Props = {
    tenants: { id: number; name: string }[];
    tokens: {
        id: number;
        name: string;
        tenant: string | null;
        last_used_at: string | null;
        created_at: string;
    }[];
    newToken: string | null;
    mcpUrl: string;
    apiUrl: string;
};

const selectClass =
    'border-input h-9 w-full rounded-md border bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50';

export default function ApiTokens({
    tenants,
    tokens,
    newToken,
    mcpUrl,
    apiUrl,
}: Props) {
    return (
        <>
            <Head title="API tokeny" />
            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="API tokeny a MCP"
                    description="Token dovolí AI nebo skriptu zapisovat a číst data včelařství. Má stejná práva jako ty a platí jen pro jedno včelařství."
                />

                {newToken && (
                    <Alert>
                        <AlertTitle>Nový token</AlertTitle>
                        <AlertDescription className="space-y-3">
                            <p>Zkopíruj ho teď, znovu se nezobrazí.</p>
                            <div className="flex items-center gap-2">
                                <code className="rounded bg-muted px-2 py-1 font-mono text-xs break-all">
                                    {newToken}
                                </code>
                                <Button
                                    size="sm"
                                    variant="outline"
                                    onClick={() =>
                                        navigator.clipboard.writeText(newToken)
                                    }
                                >
                                    Kopírovat
                                </Button>
                            </div>
                            <p>Připojení do Claude Code:</p>
                            <code className="block rounded bg-muted px-2 py-1 font-mono text-xs break-all">
                                {`claude mcp add --transport http beemon ${mcpUrl} --header "Authorization: Bearer ${newToken}"`}
                            </code>
                        </AlertDescription>
                    </Alert>
                )}

                {tenants.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        Nejsi členem žádného včelařství.
                    </p>
                ) : (
                    <Form
                        {...store.form()}
                        options={{ preserveScroll: true }}
                        resetOnSuccess
                        className="grid gap-4 md:grid-cols-3 md:items-end"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="name">Název</Label>
                                    <Input
                                        id="name"
                                        name="name"
                                        placeholder="Např. Claude na notebooku"
                                        required
                                    />
                                    <InputError message={errors.name} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="tenant_id">
                                        Včelařství
                                    </Label>
                                    <select
                                        id="tenant_id"
                                        name="tenant_id"
                                        className={selectClass}
                                        required
                                    >
                                        {tenants.map((t) => (
                                            <option key={t.id} value={t.id}>
                                                {t.name}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <Button disabled={processing}>
                                    Vytvořit token
                                </Button>
                            </>
                        )}
                    </Form>
                )}

                <table className="w-full text-sm">
                    <thead className="text-left text-muted-foreground">
                        <tr>
                            <th className="py-2">Název</th>
                            <th>Včelařství</th>
                            <th>Naposledy použit</th>
                            <th />
                        </tr>
                    </thead>
                    <tbody>
                        {tokens.map((t) => (
                            <tr key={t.id} className="border-t">
                                <td className="py-2 font-medium">{t.name}</td>
                                <td>{t.tenant ?? '—'}</td>
                                <td>{dateTime(t.last_used_at)}</td>
                                <td className="text-right">
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() => {
                                            if (
                                                confirm(
                                                    `Zrušit token ${t.name}?`,
                                                )
                                            )
                                                router.delete(
                                                    destroy.url(t.id),
                                                    { preserveScroll: true },
                                                );
                                        }}
                                    >
                                        Zrušit
                                    </Button>
                                </td>
                            </tr>
                        ))}
                        {tokens.length === 0 && (
                            <tr>
                                <td
                                    className="py-2 text-muted-foreground"
                                    colSpan={4}
                                >
                                    Žádné tokeny.
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>

                <p className="text-xs text-muted-foreground">
                    MCP: <code>{mcpUrl}</code> · REST API: <code>{apiUrl}</code>{' '}
                    (hlavička <code>Authorization: Bearer …</code>)
                </p>
            </div>
        </>
    );
}

ApiTokens.layout = {
    breadcrumbs: [{ title: 'API tokeny', href: index() }],
};
