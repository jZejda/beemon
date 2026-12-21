import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';

/** Čerstvě vygenerovaný API klíč, zobrazí se jen jednou. */
export function NewKey({
    newKey,
}: {
    newKey: { device: string; key: string };
}) {
    return (
        <Alert>
            <AlertTitle>API klíč pro „{newKey.device}“</AlertTitle>
            <AlertDescription className="space-y-2">
                <p>
                    Zkopíruj ho teď, znovu se už nezobrazí. Zařízení ho posílá v
                    hlavičce X-Api-Key.
                </p>
                <div className="flex items-center gap-2">
                    <code className="rounded bg-muted px-2 py-1 font-mono text-sm break-all">
                        {newKey.key}
                    </code>
                    <Button
                        size="sm"
                        variant="outline"
                        onClick={() =>
                            navigator.clipboard.writeText(newKey.key)
                        }
                    >
                        Kopírovat
                    </Button>
                </div>
            </AlertDescription>
        </Alert>
    );
}
