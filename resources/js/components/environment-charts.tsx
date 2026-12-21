import {
    CartesianGrid,
    Legend,
    Line,
    LineChart,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';
import { dateTime, environment } from '@/lib/format';

export type EnvironmentSeries = {
    gateway_id: number;
    name: string;
    points: {
        t: string;
        temperature_c: number | null;
        humidity_pct: number | null;
    }[];
};

/** Každá brána má vlastní graf, hodnoty z různých čidel se nemíchají. */
export function EnvironmentCharts({ series }: { series: EnvironmentSeries[] }) {
    if (series.length === 0) {
        return (
            <p className="py-6 text-center text-sm text-muted-foreground">
                V tomto období nejsou žádné údaje o teplotě ani vlhkosti.
            </p>
        );
    }

    return (
        <div className="space-y-6">
            {series.map((s) => {
                const last = s.points[s.points.length - 1];
                const data = s.points.map((p) => ({
                    ...p,
                    t: new Date(p.t).getTime(),
                }));

                return (
                    <div key={s.gateway_id} className="space-y-2">
                        <p className="text-sm">
                            <span className="font-medium">{s.name}</span>
                            <span className="ml-2 text-muted-foreground">
                                {environment(
                                    last?.temperature_c,
                                    last?.humidity_pct,
                                )}
                            </span>
                        </p>
                        <div className="h-56 w-full">
                            <ResponsiveContainer>
                                <LineChart
                                    data={data}
                                    margin={{ left: 8, right: 16, top: 8 }}
                                >
                                    <CartesianGrid
                                        strokeDasharray="3 3"
                                        strokeOpacity={0.3}
                                    />
                                    <XAxis
                                        dataKey="t"
                                        type="number"
                                        scale="time"
                                        domain={['dataMin', 'dataMax']}
                                        tickFormatter={(v) =>
                                            new Date(v).toLocaleDateString(
                                                'cs-CZ',
                                                {
                                                    day: 'numeric',
                                                    month: 'numeric',
                                                },
                                            )
                                        }
                                    />
                                    <YAxis
                                        yAxisId="temp"
                                        unit=" °C"
                                        width={60}
                                    />
                                    <YAxis
                                        yAxisId="hum"
                                        orientation="right"
                                        domain={[0, 100]}
                                        unit=" %"
                                        width={55}
                                    />
                                    <Tooltip
                                        labelFormatter={(v) =>
                                            dateTime(
                                                new Date(
                                                    v as number,
                                                ).toISOString(),
                                            )
                                        }
                                    />
                                    <Legend />
                                    <Line
                                        yAxisId="temp"
                                        type="monotone"
                                        dataKey="temperature_c"
                                        name="Teplota °C"
                                        stroke="#f59e0b"
                                        dot={data.length < 2}
                                        connectNulls
                                        isAnimationActive={false}
                                    />
                                    <Line
                                        yAxisId="hum"
                                        type="monotone"
                                        dataKey="humidity_pct"
                                        name="Vlhkost %"
                                        stroke="#0ea5e9"
                                        dot={data.length < 2}
                                        connectNulls
                                        isAnimationActive={false}
                                    />
                                </LineChart>
                            </ResponsiveContainer>
                        </div>
                    </div>
                );
            })}
        </div>
    );
}
