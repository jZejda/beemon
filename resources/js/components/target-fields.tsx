import { useState } from 'react';
import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';

export type LocationWithHives = {
    id: number;
    name: string;
    hives: { id: number; name: string }[];
};

const selectClass =
    'border-input h-9 w-full rounded-md border bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50';

/** Výběr stanoviště a (volitelně) úlu z něj. Posílá pole location a hive. */
export function TargetFields({
    locations,
    locationRequired = true,
    error,
}: {
    locations: LocationWithHives[];
    locationRequired?: boolean;
    error?: string;
}) {
    const [locationId, setLocationId] = useState<string>(
        locationRequired && locations[0] ? String(locations[0].id) : '',
    );
    const hives =
        locations.find((l) => String(l.id) === locationId)?.hives ?? [];

    return (
        <>
            <div className="grid gap-2">
                <Label htmlFor="location">Stanoviště</Label>
                <select
                    id="location"
                    name="location"
                    className={selectClass}
                    value={locationId}
                    onChange={(e) => setLocationId(e.target.value)}
                    required={locationRequired}
                >
                    {!locationRequired && <option value="">—</option>}
                    {locations.map((l) => (
                        <option key={l.id} value={l.id}>
                            {l.name}
                        </option>
                    ))}
                </select>
                <InputError message={error} />
            </div>
            <div className="grid gap-2">
                <Label htmlFor="hive">Úl (nepovinné)</Label>
                <select
                    id="hive"
                    name="hive"
                    className={selectClass}
                    defaultValue=""
                    key={locationId}
                >
                    <option value="">celé stanoviště</option>
                    {hives.map((h) => (
                        <option key={h.id} value={h.id}>
                            {h.name}
                        </option>
                    ))}
                </select>
            </div>
        </>
    );
}
