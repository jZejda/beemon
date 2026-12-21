import { Form } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { store } from '@/routes/journal';

type Field = {
    name: string;
    label: string;
    type: 'text' | 'number' | 'select' | 'boolean';
    required: boolean;
    options: string[];
};

export type JournalFormData = {
    types: {
        value: string;
        label: string;
        relatedHive: 'required' | 'optional' | null;
        fields: Field[];
    }[];
    locations: { id: number; name: string }[];
    hives: {
        id: number;
        name: string;
        code: string | null;
        location_id: number;
    }[];
};

const selectClass =
    'h-9 w-full rounded-md border border-input bg-background px-3 text-sm';

function today(): string {
    const now = new Date();
    now.setMinutes(now.getMinutes() - now.getTimezoneOffset());

    return now.toISOString().slice(0, 10);
}

export function JournalForm({
    form,
    preselected = [],
    onSuccess,
}: {
    form: JournalFormData;
    preselected?: number[];
    onSuccess?: () => void;
}) {
    const [typeValue, setType] = useState(form.types[0]?.value ?? '');
    const [selected, setSelected] = useState<number[]>(preselected);
    const type = form.types.find((t) => t.value === typeValue);

    const toggle = (ids: number[], on: boolean) =>
        setSelected((current) =>
            on
                ? [...new Set([...current, ...ids])]
                : current.filter((id) => !ids.includes(id)),
        );

    if (form.hives.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">Nejdřív přidej úly.</p>
        );
    }

    return (
        <Form
            {...store.form()}
            options={{ preserveScroll: true }}
            onSuccess={() => {
                setSelected(preselected);
                onSuccess?.();
            }}
            resetOnSuccess
            className="grid gap-4"
        >
            {({ processing, errors }) => (
                <>
                    <fieldset className="grid gap-2">
                        <legend className="mb-2 text-sm font-medium">
                            Včelstva
                        </legend>
                        {form.locations.map((location) => {
                            const hives = form.hives.filter(
                                (h) => h.location_id === location.id,
                            );

                            if (hives.length === 0) {
                                return null;
                            }

                            const ids = hives.map((h) => h.id);
                            const all = ids.every((id) =>
                                selected.includes(id),
                            );

                            return (
                                <div
                                    key={location.id}
                                    className="flex flex-wrap items-center gap-2"
                                >
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="ghost"
                                        onClick={() => toggle(ids, !all)}
                                    >
                                        {location.name}
                                        {all ? ' ✓' : ' (vše)'}
                                    </Button>
                                    {hives.map((h) => (
                                        <label
                                            key={h.id}
                                            className="flex cursor-pointer items-center gap-2 rounded-md border px-3 py-1.5 text-sm has-checked:border-primary has-checked:bg-muted"
                                        >
                                            <input
                                                type="checkbox"
                                                name="hives[]"
                                                value={h.id}
                                                checked={selected.includes(
                                                    h.id,
                                                )}
                                                onChange={(e) =>
                                                    toggle(
                                                        [h.id],
                                                        e.target.checked,
                                                    )
                                                }
                                            />
                                            {h.code ?? h.name}
                                        </label>
                                    ))}
                                </div>
                            );
                        })}
                        <InputError message={errors.hives} />
                    </fieldset>

                    <div className="grid gap-4 md:grid-cols-4">
                        <div className="grid content-start gap-2">
                            <Label htmlFor="type">Zásah</Label>
                            <select
                                id="type"
                                name="type"
                                className={selectClass}
                                value={typeValue}
                                onChange={(e) => setType(e.target.value)}
                            >
                                {form.types.map((t) => (
                                    <option key={t.value} value={t.value}>
                                        {t.label}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div className="grid content-start gap-2">
                            <Label htmlFor="occurred_on">Datum</Label>
                            <Input
                                id="occurred_on"
                                name="occurred_on"
                                type="date"
                                defaultValue={today()}
                                max={today()}
                                required
                            />
                            <InputError
                                message={
                                    errors.occurred_on ?? errors.treated_on
                                }
                            />
                        </div>

                        {type?.value === 'move' && (
                            <div className="grid content-start gap-2 md:col-span-2">
                                <Label htmlFor="to_location">
                                    Na stanoviště
                                </Label>
                                <select
                                    id="to_location"
                                    name="to_location"
                                    className={selectClass}
                                    required
                                    defaultValue=""
                                >
                                    <option value="" disabled>
                                        Vyber stanoviště
                                    </option>
                                    {form.locations.map((l) => (
                                        <option key={l.id} value={l.id}>
                                            {l.name}
                                        </option>
                                    ))}
                                </select>
                                <p className="text-xs text-muted-foreground">
                                    Váhy se přesouvají zvlášť v detailu úlu nebo
                                    brány.
                                </p>
                                <InputError message={errors.to_location} />
                            </div>
                        )}

                        {type?.relatedHive && (
                            <div className="grid content-start gap-2">
                                <Label htmlFor="related_hive">Do úlu</Label>
                                <select
                                    id="related_hive"
                                    name="related_hive"
                                    className={selectClass}
                                    required={type.relatedHive === 'required'}
                                    defaultValue=""
                                >
                                    <option value="">
                                        {type.relatedHive === 'required'
                                            ? 'Vyber úl'
                                            : '—'}
                                    </option>
                                    {form.hives
                                        .filter((h) => !selected.includes(h.id))
                                        .map((h) => (
                                            <option key={h.id} value={h.id}>
                                                {[h.name, h.code]
                                                    .filter(Boolean)
                                                    .join(' · ')}
                                            </option>
                                        ))}
                                </select>
                                <InputError message={errors.related_hive} />
                            </div>
                        )}

                        {type?.fields.map((f) => (
                            <div
                                key={`${type.value}.${f.name}`}
                                className="grid content-start gap-2"
                            >
                                <Label htmlFor={`data-${f.name}`}>
                                    {f.label}
                                </Label>
                                {f.type === 'select' ? (
                                    <select
                                        id={`data-${f.name}`}
                                        name={`data[${f.name}]`}
                                        className={selectClass}
                                        required={f.required}
                                        defaultValue={
                                            f.required ? f.options[0] : ''
                                        }
                                    >
                                        {!f.required && (
                                            <option value="">—</option>
                                        )}
                                        {f.options.map((o) => (
                                            <option key={o} value={o}>
                                                {o}
                                            </option>
                                        ))}
                                    </select>
                                ) : f.type === 'boolean' ? (
                                    <input
                                        id={`data-${f.name}`}
                                        type="checkbox"
                                        name={`data[${f.name}]`}
                                        value="1"
                                        className="size-5"
                                    />
                                ) : (
                                    <Input
                                        id={`data-${f.name}`}
                                        name={`data[${f.name}]`}
                                        type={f.type}
                                        step={
                                            f.type === 'number'
                                                ? 'any'
                                                : undefined
                                        }
                                        min={
                                            f.type === 'number' ? 0 : undefined
                                        }
                                        required={f.required}
                                    />
                                )}
                                <InputError
                                    message={
                                        errors[`data.${f.name}`] ??
                                        errors[f.name]
                                    }
                                />
                            </div>
                        ))}

                        <div className="grid content-start gap-2 md:col-span-4">
                            <Label htmlFor="note">Poznámka</Label>
                            <Input
                                id="note"
                                name="note"
                                required={type?.value === 'other'}
                            />
                            <InputError message={errors.note} />
                        </div>
                    </div>

                    <div>
                        <Button disabled={processing || selected.length === 0}>
                            Zapsat
                            {selected.length > 1 &&
                                ` (úlů: ${selected.length})`}
                        </Button>
                    </div>
                </>
            )}
        </Form>
    );
}
