import { Form, Head, Link, router, usePage } from '@inertiajs/react';
import { Pencil } from 'lucide-react';
import { useState } from 'react';
import type { DragEvent } from 'react';
import PageHeader from '@/components/page-header';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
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
import { arrange, destroy, index, store } from '@/routes/boxes';
import { index as frameSizes } from '@/routes/frame-sizes';
import type { Auth } from '@/types';

type Box = {
    id: number;
    code: string;
    size: string;
    height: number;
    frames: number;
    orientation: 'warm' | 'cold' | null;
    // Mřížka leží na tomto nástavku.
    excluder: boolean;
    note: string | null;
};
type Stack = {
    hive_id: number;
    name: string;
    code: string | null;
    boxes: Box[];
};
type Props = {
    locations: { id: number; name: string }[];
    locationId: number | null;
    date: string;
    isToday: boolean;
    stacks: Stack[];
    storage: Box[];
    sizes: { code: string; label: string; favorite: boolean }[];
};

type Layout = { stacks: Stack[]; storage: Box[] };

const selectClass =
    'h-9 rounded-md border border-input bg-background px-3 text-sm';

/** Vyjme nástavek odkudkoli a vloží do cíle. Pozice se počítá odspodu, sklad je hive_id null. */
function place(
    layout: Layout,
    id: number,
    hiveId: number | null,
    position: number,
): Layout {
    const all = [...layout.storage, ...layout.stacks.flatMap((s) => s.boxes)];
    const box = all.find((b) => b.id === id);

    if (!box) {
        return layout;
    }

    const source = layout.stacks.find((s) => s.boxes.some((b) => b.id === id));
    const from = source?.boxes.findIndex((b) => b.id === id) ?? -1;

    // Puštění na stejné místo nic nemění.
    if (
        source?.hive_id === hiveId &&
        (position === from || position === from + 1)
    ) {
        return layout;
    }

    // Mřížka zůstane na místě: přejde na nástavek pod vyjmutým.
    const below = box.excluder && from > 0 ? source?.boxes[from - 1].id : null;
    const moved = { ...box, excluder: false };

    const stacks = layout.stacks.map((stack) => {
        const boxes = stack.boxes
            .filter((b) => b.id !== id)
            .map((b) => (b.id === below ? { ...b, excluder: true } : b));

        if (stack.hive_id === hiveId) {
            // Vyjmutím z téhož sloupce se cílová pozice posune.
            const at =
                stack === source && from < position ? position - 1 : position;
            boxes.splice(at, 0, moved);
        }

        return { ...stack, boxes };
    });
    const storage = layout.storage.filter((b) => b.id !== id);

    if (hiveId === null) {
        storage.push({ ...moved, orientation: null });
    }

    return { stacks, storage };
}

export default function Boxes(props: Props) {
    return (
        <>
            <Head title="Nástavky" />
            {/* Po uložení nebo přepnutí se rozpracované uspořádání zahodí a načte ze serveru. */}
            <Editor
                key={JSON.stringify([
                    props.locationId,
                    props.date,
                    props.stacks,
                    props.storage,
                ])}
                {...props}
            />
        </>
    );
}

function Editor({
    locations,
    locationId,
    date,
    isToday,
    stacks,
    storage,
    sizes,
}: Props) {
    const { auth, errors } = usePage<{
        auth: Auth;
        errors: Record<string, string>;
    }>().props;
    const canManage = auth.can.includes('hives.manage');
    const [layout, setLayout] = useState<Layout>({ stacks, storage });
    const [selected, setSelected] = useState<number | null>(null);
    // Tažený nástavek a místo pod kurzorem ("úl:pozice", nebo "storage").
    const [dragging, setDragging] = useState<number | null>(null);
    const [over, setOver] = useState<string | null>(null);
    const moving = dragging ?? selected;
    // Do skladu má smysl přesouvat jen to, co v něm ještě neleží.
    const stored = layout.storage.some((b) => b.id === moving);
    const movingCode = [
        ...layout.storage,
        ...layout.stacks.flatMap((s) => s.boxes),
    ].find((b) => b.id === moving)?.code;
    const [dirty, setDirty] = useState(false);
    const [changeDate, setChangeDate] = useState(date);
    const [saving, setSaving] = useState(false);
    const [editing, setEditing] = useState<Box | null>(null);
    // Zpětné datum jen zobrazuje; úpravy se zapisují ze současného stavu.
    const editable = canManage && isToday;
    const today = isToday ? date : undefined;

    const move = (id: number, hiveId: number | null, position: number) => {
        setLayout((current) => place(current, id, hiveId, position));
        setSelected(null);
        setDragging(null);
        setOver(null);
        setDirty(true);
    };

    // Cíl přetažení: celý sloupec (navrch), mezera mezi nástavky, nebo sklad.
    const dropTarget = (key: string, hiveId: number | null, position: number) =>
        editable
            ? {
                  onDragOver: (e: DragEvent) => {
                      e.preventDefault();
                      e.stopPropagation();
                      setOver(key);
                  },
                  onDrop: (e: DragEvent) => {
                      e.preventDefault();
                      e.stopPropagation();
                      move(
                          Number(e.dataTransfer.getData('text/plain')),
                          hiveId,
                          position,
                      );
                  },
              }
            : {};

    const change = (id: number, patch: (box: Box) => Partial<Box>) => {
        const apply = (b: Box) => (b.id === id ? { ...b, ...patch(b) } : b);

        setLayout((current) => ({
            stacks: current.stacks.map((s) => ({
                ...s,
                boxes: s.boxes.map(apply),
            })),
            storage: current.storage.map(apply),
        }));
        setDirty(true);
    };

    const save = () =>
        router.post(
            arrange.url(),
            {
                date: changeDate,
                stacks: layout.stacks.map((s) => ({
                    hive_id: s.hive_id,
                    boxes: s.boxes.map((b) => ({
                        id: b.id,
                        orientation: b.orientation,
                        frames: b.frames,
                        excluder: b.excluder,
                        note: b.note,
                    })),
                })),
                storage: layout.storage.map((b) => ({
                    id: b.id,
                    frames: b.frames,
                    note: b.note,
                })),
            },
            {
                preserveScroll: true,
                preserveState: true,
                onStart: () => setSaving(true),
                onFinish: () => setSaving(false),
            },
        );

    const show = (query: { location?: number; date?: string }) => {
        if (dirty && !confirm('Zahodit neuložené změny?')) {
            return;
        }

        router.get(
            index.url({
                query: {
                    location: query.location ?? locationId ?? undefined,
                    date: query.date ?? (isToday ? undefined : date),
                },
            }),
        );
    };

    const boxCard = (box: Box, inHive: boolean) => (
        <div
            key={box.id}
            draggable={editable}
            onDragStart={(e) => {
                e.dataTransfer.setData('text/plain', String(box.id));
                e.dataTransfer.effectAllowed = 'move';
                // Až po zahájení tažení: rozbalení cílů hned by ho v prohlížeči zrušilo.
                setTimeout(() => setDragging(box.id), 0);
            }}
            onDragEnd={() => {
                setDragging(null);
                setOver(null);
            }}
            onClick={() =>
                editable && setSelected(selected === box.id ? null : box.id)
            }
            style={{ minHeight: `${box.height * 2.5 + 12}px` }}
            className={`flex items-center rounded-md border-2 bg-amber-100 px-2 text-sm text-amber-950 dark:bg-amber-900/40 dark:text-amber-100 ${
                selected === box.id
                    ? 'border-primary ring-2 ring-primary'
                    : 'border-amber-700/40'
            } ${editable ? 'cursor-grab' : ''} ${dragging === box.id ? 'opacity-40' : ''}`}
        >
            <div className="w-full min-w-0 py-1">
                <div className="flex items-center justify-between gap-1">
                    <span className="truncate">
                        <span className="font-mono font-semibold">
                            {box.code}
                        </span>{' '}
                        <span className="text-xs">{box.size}</span>
                    </span>
                    {editable && (
                        <button
                            type="button"
                            aria-label={`Upravit ${box.code}`}
                            onClick={(e) => {
                                e.stopPropagation();
                                setEditing(box);
                            }}
                            className="rounded p-1 hover:bg-amber-700/20"
                        >
                            <Pencil className="size-3.5" />
                        </button>
                    )}
                </div>
                <div className="flex items-center justify-between gap-1 text-xs">
                    <span className="opacity-70">{box.frames} rámků</span>
                    {inHive && (
                        <button
                            type="button"
                            disabled={!editable}
                            onClick={(e) => {
                                e.stopPropagation();
                                change(box.id, (b) => ({
                                    orientation:
                                        b.orientation === 'warm'
                                            ? 'cold'
                                            : 'warm',
                                }));
                            }}
                            title="Teplá stavba: rámky rovnoběžně s česnem. Studená: kolmo na česno."
                            className="rounded border border-current/30 px-1.5 py-0.5"
                        >
                            {box.orientation === 'warm'
                                ? '═ teplá'
                                : box.orientation === 'cold'
                                  ? '║ studená'
                                  : '? stavba'}
                        </button>
                    )}
                </div>
                {box.note && (
                    <p className="text-xs break-words italic opacity-80">
                        {box.note}
                    </p>
                )}
            </div>
        </div>
    );

    // Mřížka mezi nástavkem a tím nad ním.
    const excluder = (box: Box, isTop: boolean) => {
        if (box.excluder) {
            return (
                <button
                    type="button"
                    disabled={!editable}
                    onClick={() => change(box.id, () => ({ excluder: false }))}
                    title="Mateří mřížka. Kliknutím ji odebereš."
                    className="my-0.5 w-full border-y-4 border-dotted border-foreground/70 text-center text-xs font-semibold"
                >
                    mřížka{editable && ' ✕'}
                </button>
            );
        }

        if (!editable || isTop || moving !== null) {
            return null;
        }

        return (
            <button
                type="button"
                onClick={() => change(box.id, () => ({ excluder: true }))}
                className="w-full text-center text-xs text-muted-foreground/60 hover:text-foreground"
            >
                + mřížka
            </button>
        );
    };

    // Místo mezi nástavky: cíl přetažení i druhého ťuknutí.
    const slot = (hiveId: number, position: number) => {
        if (!editable) {
            return null;
        }

        const key = `${hiveId}:${position}`;
        const hovered = over === key;

        // Výška se při najetí nemění, jinak by cíl pod kurzorem uskakoval.
        return (
            <button
                type="button"
                aria-label="Vložit sem"
                {...dropTarget(key, hiveId, position)}
                onClick={() =>
                    selected !== null && move(selected, hiveId, position)
                }
                className={`my-0.5 w-full rounded-md text-xs font-medium transition-colors ${
                    moving === null
                        ? 'h-0.5'
                        : hovered
                          ? 'h-9 border-2 border-primary bg-primary text-primary-foreground'
                          : 'h-9 border-2 border-dashed border-primary/50 bg-primary/5 text-muted-foreground'
                }`}
            >
                {moving !== null &&
                    (hovered ? `▼ pustit ${movingCode} sem` : 'sem')}
            </button>
        );
    };

    return (
        <div className="space-y-6 p-4">
            <PageHeader
                image="hive-boxes"
                title="Nástavky"
                description="Jak jsou nástavky poskládané v úlech na stanovišti a co leží ve skladu. Nástavek přetáhni na nové místo, na mobilu na něj ťukni a pak na „sem“. Dole je česno."
            />

            <div className="flex flex-wrap items-end gap-3">
                <div className="grid gap-1">
                    <Label htmlFor="location">Stanoviště</Label>
                    <select
                        id="location"
                        className={selectClass}
                        value={locationId ?? ''}
                        onChange={(e) =>
                            show({ location: Number(e.target.value) })
                        }
                    >
                        {locations.map((l) => (
                            <option key={l.id} value={l.id}>
                                {l.name}
                            </option>
                        ))}
                    </select>
                </div>
                <div className="grid gap-1">
                    <Label htmlFor="view-date">Stav ke dni</Label>
                    <Input
                        id="view-date"
                        type="date"
                        value={date}
                        max={today}
                        onChange={(e) =>
                            e.target.value && show({ date: e.target.value })
                        }
                    />
                </div>
                {!isToday && (
                    <Button
                        variant="outline"
                        onClick={() => router.get(index.url())}
                    >
                        Zpět na dnešek
                    </Button>
                )}
                <Button variant="outline" className="ml-auto" asChild>
                    <Link href={frameSizes()}>Rámkové míry</Link>
                </Button>
            </div>

            {editable && dirty && (
                <div className="sticky top-2 z-10 flex flex-wrap items-end gap-3 rounded-lg border bg-background p-3 shadow">
                    <div className="grid gap-1">
                        <Label htmlFor="change-date">Kdy se to stalo</Label>
                        <Input
                            id="change-date"
                            type="date"
                            value={changeDate}
                            max={today}
                            onChange={(e) => setChangeDate(e.target.value)}
                        />
                    </div>
                    <Button onClick={save} disabled={saving}>
                        Uložit změny
                    </Button>
                    <Button
                        variant="outline"
                        onClick={() => {
                            setLayout({ stacks, storage });
                            setDirty(false);
                            setSelected(null);
                        }}
                    >
                        Zrušit
                    </Button>
                </div>
            )}
            <InputError message={errors.boxes ?? errors.date} />

            {/* Sloupce jsou stejně vysoké, takže všechny úly stojí na jedné zemi. */}
            <div className="flex overflow-x-auto pb-2">
                {layout.stacks.map((stack) => (
                    <div
                        key={stack.hive_id}
                        className="flex w-52 shrink-0 flex-col"
                    >
                        <p className="mb-1 truncate px-2 text-center text-sm font-medium">
                            {stack.name}
                            {stack.code && (
                                <span className="ml-1 font-mono text-xs text-muted-foreground">
                                    {stack.code}
                                </span>
                            )}
                        </p>
                        <div
                            {...dropTarget(
                                `${stack.hive_id}:${stack.boxes.length}`,
                                stack.hive_id,
                                stack.boxes.length,
                            )}
                            className={`mx-2 flex min-h-64 flex-1 flex-col justify-end rounded-md ${
                                over?.startsWith(`${stack.hive_id}:`)
                                    ? 'bg-primary/10'
                                    : ''
                            }`}
                        >
                            {slot(stack.hive_id, stack.boxes.length)}
                            {stack.boxes
                                .map((box, level) => (
                                    <div key={box.id}>
                                        {excluder(
                                            box,
                                            level === stack.boxes.length - 1,
                                        )}
                                        {boxCard(box, true)}
                                        {slot(stack.hive_id, level)}
                                    </div>
                                ))
                                .reverse()}
                        </div>
                        <div className="h-2 bg-foreground/60" />
                    </div>
                ))}
                {layout.stacks.length === 0 && (
                    <p className="text-sm text-muted-foreground">
                        Na tomto stanovišti nejsou žádné úly.
                    </p>
                )}
            </div>

            <Card
                {...dropTarget('storage', null, 0)}
                className={
                    over === 'storage'
                        ? 'border-2 border-primary bg-primary/10'
                        : moving !== null && !stored
                          ? 'border-2 border-dashed border-primary/50'
                          : ''
                }
            >
                <CardHeader>
                    <CardTitle>Sklad</CardTitle>
                </CardHeader>
                <CardContent className="space-y-4">
                    <div className="flex flex-wrap items-center gap-2">
                        {layout.storage.map((box) => (
                            <div key={box.id} className="w-40">
                                {boxCard(box, false)}
                                {editable && selected === box.id && !dirty && (
                                    <Button
                                        size="sm"
                                        variant="ghost"
                                        onClick={() => {
                                            if (
                                                confirm(
                                                    `Vyřadit nástavek ${box.code}?`,
                                                )
                                            ) {
                                                router.delete(
                                                    destroy.url(box.id),
                                                    { preserveScroll: true },
                                                );
                                            }
                                        }}
                                    >
                                        Vyřadit
                                    </Button>
                                )}
                            </div>
                        ))}
                        {layout.storage.length === 0 && (
                            <p className="text-sm text-muted-foreground">
                                Ve skladu nic není.
                            </p>
                        )}
                    </div>
                    {editable && selected !== null && !stored && (
                        <Button
                            variant="outline"
                            onClick={() => move(selected, null, 0)}
                        >
                            Přesunout {movingCode} do skladu
                        </Button>
                    )}

                    {editable && !dirty && (
                        <Form
                            {...store.form()}
                            options={{ preserveScroll: true }}
                            className="flex flex-wrap items-end gap-3"
                        >
                            {({ processing, errors }) => (
                                <>
                                    <div className="grid gap-1">
                                        <Label htmlFor="frame_size">
                                            Rámková míra
                                        </Label>
                                        <select
                                            id="frame_size"
                                            name="frame_size"
                                            className={selectClass}
                                        >
                                            {[true, false].map((fav) => {
                                                const group = sizes.filter(
                                                    (s) => s.favorite === fav,
                                                );

                                                return group.length ? (
                                                    <optgroup
                                                        key={String(fav)}
                                                        label={
                                                            fav
                                                                ? 'Oblíbené'
                                                                : 'Ostatní'
                                                        }
                                                    >
                                                        {group.map((s) => (
                                                            <option
                                                                key={s.code}
                                                                value={s.code}
                                                            >
                                                                {s.label}
                                                            </option>
                                                        ))}
                                                    </optgroup>
                                                ) : null;
                                            })}
                                        </select>
                                    </div>
                                    <div className="grid gap-1">
                                        <Label htmlFor="count">Počet</Label>
                                        <Input
                                            id="count"
                                            name="count"
                                            type="number"
                                            min={1}
                                            max={50}
                                            defaultValue={1}
                                            className="w-20"
                                        />
                                        <InputError message={errors.count} />
                                    </div>
                                    <div className="grid gap-1">
                                        <Label htmlFor="frames">Rámků</Label>
                                        <Input
                                            id="frames"
                                            name="frames"
                                            type="number"
                                            min={1}
                                            max={20}
                                            defaultValue={11}
                                            className="w-20"
                                        />
                                        <InputError message={errors.frames} />
                                    </div>
                                    <Button disabled={processing}>
                                        Přidat nástavky
                                    </Button>
                                </>
                            )}
                        </Form>
                    )}
                </CardContent>
            </Card>

            <Dialog
                open={editing !== null}
                onOpenChange={(open) => !open && setEditing(null)}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Nástavek {editing?.code}</DialogTitle>
                        <DialogDescription>
                            Změny potvrdíš tlačítkem „Uložit změny“.
                        </DialogDescription>
                    </DialogHeader>
                    <form
                        className="space-y-4"
                        onSubmit={(e) => {
                            e.preventDefault();

                            if (!editing) {
                                return;
                            }

                            const { frames, note } = Object.fromEntries(
                                new FormData(e.currentTarget),
                            ) as Record<string, string>;
                            change(editing.id, () => ({
                                frames: Number(frames),
                                note: note.trim() || null,
                            }));
                            setEditing(null);
                        }}
                    >
                        <div className="grid gap-1">
                            <Label htmlFor="edit-frames">Počet rámků</Label>
                            <Input
                                id="edit-frames"
                                name="frames"
                                type="number"
                                min={1}
                                max={20}
                                required
                                defaultValue={editing?.frames}
                                className="w-24"
                            />
                        </div>
                        <div className="grid gap-1">
                            <Label htmlFor="edit-note">Popis</Label>
                            <Input
                                id="edit-note"
                                name="note"
                                maxLength={200}
                                defaultValue={editing?.note ?? ''}
                            />
                        </div>
                        <DialogFooter>
                            <Button>Hotovo</Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    );
}

Boxes.layout = {
    breadcrumbs: [{ title: 'Nástavky', href: index() }],
};
