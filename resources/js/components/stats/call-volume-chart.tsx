import { useEffect, useState } from 'react';
import { Bar, BarChart, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts';
import { stats as statsRoute } from '@/routes/calls';

interface VolumeDay {
    date: string;
    count: number;
}

export function CallVolumeChart() {
    const [data, setData] = useState<VolumeDay[] | null>(null);

    useEffect(() => {
        fetch(statsRoute.url())
            .then((r) => r.json())
            .then((json) => setData(json.volume_by_day as VolumeDay[]))
            .catch(() => {});
    }, []);

    return (
        <div className="rounded-xl border border-sidebar-border/70 bg-card p-4 dark:border-sidebar-border">
            <h3 className="mb-4 text-sm font-medium">Calls — Last 7 Days</h3>
            {data === null ? (
                <div className="flex h-40 items-center justify-center">
                    <div className="h-8 w-48 animate-pulse rounded bg-muted" />
                </div>
            ) : data.length === 0 ? (
                <div className="flex h-40 items-center justify-center text-sm text-muted-foreground">No data</div>
            ) : (
                <ResponsiveContainer width="100%" height={160}>
                    <BarChart data={data} margin={{ top: 0, right: 0, left: -20, bottom: 0 }}>
                        <XAxis
                            dataKey="date"
                            tickFormatter={(v: string) => v.slice(5)}
                            tick={{ fontSize: 11 }}
                            tickLine={false}
                            axisLine={false}
                        />
                        <YAxis allowDecimals={false} tick={{ fontSize: 11 }} tickLine={false} axisLine={false} />
                        <Tooltip
                            contentStyle={{ fontSize: 12 }}
                            labelFormatter={(v: string) => `Date: ${v}`}
                            formatter={(v: number) => [v, 'Calls']}
                        />
                        <Bar dataKey="count" radius={[4, 4, 0, 0]} className="fill-primary" />
                    </BarChart>
                </ResponsiveContainer>
            )}
        </div>
    );
}
