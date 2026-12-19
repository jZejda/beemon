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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { update } from '@/routes/hives';

export type EditableHive = {
    id: number;
    name: string;
    code: string | null;
    description: string | null;
    location_id: number;
};

const selectClass =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50';

/** Úprava úlu v modálním okně. `hive = null` znamená zavřeno. */
export function HiveEditDialog({
    hive,
    locations,
    onClose,
}: {
    hive: EditableHive | null;
    locations: { id: number; name: string }[];
    onClose: () => void;
}) {
    return (
        <Dialog
            open={hive !== null}
            onOpenChange={(open) => !open && onClose()}
        >
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>Upravit úl</DialogTitle>
                    <DialogDescription>
                        Označení se tiskne na štítek s QR kódem, popis se
                        ukazuje u úlu.
                    </DialogDescription>
                </DialogHeader>

                {hive && (
                    <Form
                        key={hive.id}
                        {...update.form(hive.id)}
                        options={{ preserveScroll: true }}
                        onSuccess={onClose}
                        className="grid gap-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-4 sm:grid-cols-3">
                                    <div className="grid gap-2 sm:col-span-2">
                                        <Label htmlFor="edit-name">Název</Label>
                                        <Input
                                            id="edit-name"
                                            name="name"
                                            defaultValue={hive.name}
                                            required
                                        />
                                        <InputError message={errors.name} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="edit-code">
                                            Označení
                                        </Label>
                                        <Input
                                            id="edit-code"
                                            name="code"
                                            defaultValue={hive.code ?? ''}
                                            placeholder="A-12"
                                        />
                                        <InputError message={errors.code} />
                                    </div>
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="edit-location">
                                        Stanoviště
                                    </Label>
                                    <select
                                        id="edit-location"
                                        name="location_id"
                                        defaultValue={hive.location_id}
                                        className={selectClass}
                                    >
                                        {locations.map((l) => (
                                            <option key={l.id} value={l.id}>
                                                {l.name}
                                            </option>
                                        ))}
                                    </select>
                                    <InputError message={errors.location_id} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="edit-description">
                                        Popis
                                    </Label>
                                    <Textarea
                                        id="edit-description"
                                        name="description"
                                        defaultValue={hive.description ?? ''}
                                        rows={4}
                                        placeholder="Matka z roku 2025, silné včelstvo, nástavek navíc…"
                                    />
                                    <InputError message={errors.description} />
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
                                        Uložit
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
