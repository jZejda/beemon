import { Head, Link } from '@inertiajs/react';
import { HiveTable } from '@/components/hive-table';
import type { HiveRow } from '@/components/hive-table';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { dateTime, kg } from '@/lib/format';
import { dashboard } from '@/routes';
import { show } from '@/routes/hives';
import PageHeader from '@/components/page-header';

type Alert = {
    id: number;
    hive_id: number;
    hive: string | null;
    drop_g: number;
    before_g: number;
    after_g: number;
    detected_at: string;
};

type Props = {
    hives: HiveRow[];
    alerts: Alert[];
    stats: {
        locations: number;
        devices: number;
        silent_devices: number;
        silent_after_hours: number;
    } | null;
};

export default function Dashboard({ hives, alerts, stats }: Props) {
    return (
        <>
            <Head title="Přehled" />
            <div className="space-y-6 p-4">
                <PageHeader
                    image="dashboard"
                    title="Přehled"
                    description="Rychlý pohled na všechny úly: poslední váhy a upozornění na váhy bez signálu nebo prudký úbytek váhy."
                />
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
                {alerts.length > 0 && (
                    <Card className="border-red-300">
                        <CardHeader>
                            <CardTitle className="text-base text-red-700 dark:text-red-400">
                                Prudký úbytek váhy (posledních 7 dní)
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-1 text-sm">
                            {alerts.map((a) => (
                                <div key={a.id}>
                                    <Link
                                        href={show(a.hive_id)}
                                        className="font-medium underline-offset-4 hover:underline"
                                    >
                                        {a.hive}
                                    </Link>{' '}
                                    −{kg(a.drop_g)} (z {kg(a.before_g)} na{' '}
                                    {kg(a.after_g)}), {dateTime(a.detected_at)}
                                </div>
                            ))}
                        </CardContent>
                    </Card>
                )}
                <HiveTable hives={hives} />
            </div>
        </>
    );
}

function Stat({
    title,
    value,
    warn,
}: {
    title: string;
    value: number;
    warn?: boolean;
}) {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-sm font-medium text-muted-foreground">
                    {title}
                </CardTitle>
            </CardHeader>
            <CardContent>
                <div
                    className={
                        'text-3xl font-semibold ' + (warn ? 'text-red-600' : '')
                    }
                >
                    {value}
                </div>
            </CardContent>
        </Card>
    );
}

Dashboard.layout = {
    breadcrumbs: [{ title: 'Přehled', href: dashboard() }],
};
