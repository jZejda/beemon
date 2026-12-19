import { Head } from '@inertiajs/react';
import { HiveTable } from '@/components/hive-table';
import type { HiveRow } from '@/components/hive-table';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { dashboard } from '@/routes';

type Props = {
    hives: HiveRow[];
    stats: { locations: number; devices: number; silent_devices: number; silent_after_hours: number } | null;
};

export default function Dashboard({ hives, stats }: Props) {
    return (
        <>
            <Head title="Přehled" />
            <div className="space-y-6 p-4">
                {stats && (
                    <div className="grid gap-4 md:grid-cols-4">
                        <Stat title="Úlů" value={hives.length} />
                        <Stat title="Stanovišť" value={stats.locations} />
                        <Stat title="Vah" value={stats.devices} />
                        <Stat
                            title={`Vah bez signálu (${stats.silent_after_hours} h+)`}
                            value={stats.silent_devices}
                            warn={stats.silent_devices > 0}
                        />
                    </div>
                )}
                <HiveTable hives={hives} />
            </div>
        </>
    );
}

function Stat({ title, value, warn }: { title: string; value: number; warn?: boolean }) {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-sm font-medium text-muted-foreground">{title}</CardTitle>
            </CardHeader>
            <CardContent>
                <div className={'text-3xl font-semibold ' + (warn ? 'text-red-600' : '')}>{value}</div>
            </CardContent>
        </Card>
    );
}

Dashboard.layout = {
    breadcrumbs: [{ title: 'Přehled', href: dashboard() }],
};
