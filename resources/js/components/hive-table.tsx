import { Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { deltaKg, kg, dateTime } from '@/lib/format';
import { show } from '@/routes/hives';

export type HiveRow = {
    id: number;
    name: string;
    code: string | null;
    description: string | null;
    location_id: number;
    location: string | null;
    weight_g: number | null;
    temperature_c: string | null;
    measured_at: string | null;
    change_24h_g: number | null;
};

export function HiveTable({
    hives,
    onEdit,
}: {
    hives: HiveRow[];
    onEdit?: (hive: HiveRow) => void;
}) {
    return (
        <div className="overflow-hidden rounded-xl border">
            <table className="w-full text-sm">
                <thead className="bg-muted/50 text-left">
                    <tr>
                        <th className="p-3">Úl</th>
                        <th className="p-3">Stanoviště</th>
                        <th className="p-3">Váha</th>
                        <th className="p-3">Za 24 h</th>
                        <th className="p-3">Teplota</th>
                        <th className="p-3">Poslední měření</th>
                        {onEdit && <th className="p-3" />}
                    </tr>
                </thead>
                <tbody>
                    {hives.map((h) => (
                        <tr key={h.id} className="border-t">
                            <td className="p-3 font-medium">
                                <Link
                                    href={show(h.id)}
                                    className="underline-offset-4 hover:underline"
                                >
                                    {h.name}
                                </Link>
                                {h.code && (
                                    <span className="ml-2 rounded bg-muted px-1.5 py-0.5 font-mono text-xs text-muted-foreground">
                                        {h.code}
                                    </span>
                                )}
                                {h.description && (
                                    <span
                                        className="block max-w-xs truncate text-xs font-normal text-muted-foreground"
                                        title={h.description}
                                    >
                                        {h.description}
                                    </span>
                                )}
                            </td>
                            <td className="p-3">{h.location ?? '—'}</td>
                            <td className="p-3">{kg(h.weight_g)}</td>
                            <td
                                className={
                                    'p-3 ' +
                                    (h.change_24h_g == null
                                        ? ''
                                        : h.change_24h_g > 0
                                          ? 'text-green-600'
                                          : h.change_24h_g < 0
                                            ? 'text-red-600'
                                            : '')
                                }
                            >
                                {deltaKg(h.change_24h_g)}
                            </td>
                            <td className="p-3">
                                {h.temperature_c != null
                                    ? `${Number(h.temperature_c)} °C`
                                    : '—'}
                            </td>
                            <td className="p-3">{dateTime(h.measured_at)}</td>
                            {onEdit && (
                                <td className="p-3 text-right">
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() => onEdit(h)}
                                    >
                                        Upravit
                                    </Button>
                                </td>
                            )}
                        </tr>
                    ))}
                    {hives.length === 0 && (
                        <tr>
                            <td
                                className="p-3 text-muted-foreground"
                                colSpan={onEdit ? 7 : 6}
                            >
                                Zatím žádné úly.
                            </td>
                        </tr>
                    )}
                </tbody>
            </table>
        </div>
    );
}
