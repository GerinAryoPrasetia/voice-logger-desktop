import { useEffect, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { stats as statsRoute } from '@/routes/calls';

interface TopCaller {
    number: string;
    name: string;
    call_count: number;
}

export function TopCallers() {
    const [callers, setCallers] = useState<TopCaller[] | null>(null);

    useEffect(() => {
        fetch(statsRoute.url())
            .then((r) => r.json())
            .then((json) => setCallers(json.top_callers as TopCaller[]))
            .catch(() => {});
    }, []);

    return (
        <div className="rounded-xl border border-sidebar-border/70 bg-card p-4 dark:border-sidebar-border">
            <h3 className="mb-4 text-sm font-medium">Top Callers</h3>
            {callers === null ? (
                <div className="space-y-2">
                    {Array.from({ length: 5 }).map((_, i) => (
                        <div key={i} className="h-6 animate-pulse rounded bg-muted" />
                    ))}
                </div>
            ) : callers.length === 0 ? (
                <p className="text-sm text-muted-foreground">No data</p>
            ) : (
                <ol className="space-y-2">
                    {callers.map((caller, i) => (
                        <li key={caller.number} className="flex items-center gap-3">
                            <span className="w-4 text-right text-xs text-muted-foreground">{i + 1}.</span>
                            <div className="min-w-0 flex-1">
                                <p className="truncate text-sm font-medium">{caller.number}</p>
                                {caller.name && caller.name !== 'ANONIM' && (
                                    <p className="truncate text-xs text-muted-foreground">{caller.name}</p>
                                )}
                            </div>
                            <Badge variant="secondary">{caller.call_count}</Badge>
                        </li>
                    ))}
                </ol>
            )}
        </div>
    );
}
