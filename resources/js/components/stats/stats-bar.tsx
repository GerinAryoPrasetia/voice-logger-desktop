import { useEffect, useState } from 'react';
import { Phone, PhoneOff, Calendar, CalendarDays } from 'lucide-react';
import { stats as statsRoute } from '@/routes/calls';

interface StatsData {
    today: number;
    this_week: number;
    this_month: number;
    private_count: number;
}

function StatCard({ label, value, icon: Icon }: { label: string; value: number | null; icon: React.ElementType }) {
    return (
        <div className="rounded-xl border border-sidebar-border/70 bg-card p-4 dark:border-sidebar-border">
            <div className="flex items-center justify-between">
                <p className="text-sm text-muted-foreground">{label}</p>
                <Icon className="size-4 text-muted-foreground" />
            </div>
            <p className="mt-2 text-2xl font-semibold">
                {value === null ? <span className="animate-pulse text-muted-foreground">—</span> : value}
            </p>
        </div>
    );
}

export function StatsBar() {
    const [stats, setStats] = useState<StatsData | null>(null);

    useEffect(() => {
        fetch(statsRoute.url())
            .then((r) => r.json())
            .then((data: StatsData) => setStats(data))
            .catch(() => {});
    }, []);

    return (
        <div className="grid grid-cols-2 gap-4 md:grid-cols-4">
            <StatCard label="Today" value={stats?.today ?? null} icon={Phone} />
            <StatCard label="This Week" value={stats?.this_week ?? null} icon={CalendarDays} />
            <StatCard label="This Month" value={stats?.this_month ?? null} icon={Calendar} />
            <StatCard label="Private #" value={stats?.private_count ?? null} icon={PhoneOff} />
        </div>
    );
}
