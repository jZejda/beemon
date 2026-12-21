import { Form } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { move } from '@/routes/devices';

export type MoveTarget = {
    id: number;
    name: string;
    code: string | null;
    location: string | null;
};

export function DeviceMoveDialog({
    device,
    targets,
    onClose,
}: {
    device: { id: number; name: string } | null;
    targets: MoveTarget[];
    onClose: () => void;
}) {
    return (
        <Dialog
            open={device !== null}
            onOpenChange={(open) => !open && onClose()}
        >
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Přesunout váhu {device?.name}</DialogTitle>
                    <DialogDescription>
                        API klíč zůstane stejný, na zařízení nic neměníš.
                        Dosavadní měření zůstanou u tohoto úlu, nová se budou
                        ukládat k vybranému.
                    </DialogDescription>
                </DialogHeader>
                {device && (
                    <Form
                        {...move.form(device.id)}
                        options={{ preserveScroll: true }}
                        onSuccess={onClose}
                        className="grid gap-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="move-hive">Nový úl</Label>
                                    <select
                                        id="move-hive"
                                        name="hive_id"
                                        required
                                        defaultValue=""
                                        className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                                    >
                                        <option value="" disabled>
                                            Vyber úl
                                        </option>
                                        {targets.map((t) => (
                                            <option key={t.id} value={t.id}>
                                                {[t.name, t.code, t.location]
                                                    .filter(Boolean)
                                                    .join(' · ')}
                                            </option>
                                        ))}
                                    </select>
                                    <InputError message={errors.hive_id} />
                                </div>
                                <DialogFooter>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={onClose}
                                    >
                                        Zrušit
                                    </Button>
                                    <Button disabled={processing}>
                                        Přesunout
                                    </Button>
                                </DialogFooter>
                            </>
                        )}
                    </Form>
                )}
            </DialogContent>
        </Dialog>
    );
}
