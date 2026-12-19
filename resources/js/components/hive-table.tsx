import { Link } from '@inertiajs/react';
import { deltaKg, kg, dateTime } from '@/lib/format';
import { show } from '@/routes/hives';

export type HiveRow = {
    id: number;
    name: string;
    location_id: number;
    location: string | null;
    weight_g: number | null;
    temperature_c: string | null;
    measured_at: string | null;
    change_24h_g: number | null;
};

export function HiveTable({ hives }: { hives: HiveRow[] }) {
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
                        </tr>
                    ))}
                    {hives.length === 0 && (
                        <tr>
                            <td
                                className="p-3 text-muted-foreground"
                                colSpan={6}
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
