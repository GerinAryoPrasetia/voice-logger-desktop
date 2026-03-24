import { useEffect, useState } from 'react';
import { ChevronLeft, ChevronRight, Play, Square } from 'lucide-react';
import { AudioPlayer } from '@/components/calls/audio-player';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index as callsIndex } from '@/routes/calls';

interface CallLog {
    id: number;
    called_at: string;
    number: string;
    name: string;
    filename: string;
}

interface Pagination {
    data: CallLog[];
    current_page: number;
    last_page: number;
    total: number;
}

export function CallLogTable() {
    const [pagination, setPagination] = useState<Pagination | null>(null);
    const [page, setPage] = useState(1);
    const [number, setNumber] = useState('');
    const [dateFrom, setDateFrom] = useState('');
    const [dateTo, setDateTo] = useState('');
    const [activeFilter, setActiveFilter] = useState({ number: '', dateFrom: '', dateTo: '' });
    const [playingId, setPlayingId] = useState<number | null>(null);

    useEffect(() => {
        const params = new URLSearchParams({ page: String(page) });
        if (activeFilter.number) params.set('number', activeFilter.number);
        if (activeFilter.dateFrom) params.set('date_from', activeFilter.dateFrom);
        if (activeFilter.dateTo) params.set('date_to', activeFilter.dateTo);

        fetch(`${callsIndex.url()}?${params.toString()}`)
            .then((r) => r.json())
            .then((data: Pagination) => setPagination(data))
            .catch(() => {});
    }, [page, activeFilter]);

    function applyFilter() {
        setPage(1);
        setPlayingId(null);
        setActiveFilter({ number, dateFrom, dateTo });
    }

    function clearFilter() {
        setNumber('');
        setDateFrom('');
        setDateTo('');
        setPage(1);
        setPlayingId(null);
        setActiveFilter({ number: '', dateFrom: '', dateTo: '' });
    }

    function formatDate(dateStr: string) {
        return new Date(dateStr).toLocaleDateString('id-ID', { year: 'numeric', month: '2-digit', day: '2-digit' });
    }

    function formatTime(dateStr: string) {
        return new Date(dateStr).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    }

    return (
        <div className="rounded-xl border border-sidebar-border/70 bg-card dark:border-sidebar-border">
            {/* Filter bar */}
            <div className="flex flex-wrap items-end gap-3 border-b border-sidebar-border/50 p-4">
                <div className="flex flex-col gap-1">
                    <label className="text-xs text-muted-foreground">Number</label>
                    <Input
                        type="text"
                        placeholder="Search number..."
                        value={number}
                        onChange={(e) => setNumber(e.target.value)}
                        className="h-8 w-44 text-sm"
                        onKeyDown={(e) => e.key === 'Enter' && applyFilter()}
                    />
                </div>
                <div className="flex flex-col gap-1">
                    <label className="text-xs text-muted-foreground">From</label>
                    <Input
                        type="date"
                        value={dateFrom}
                        onChange={(e) => setDateFrom(e.target.value)}
                        className="h-8 text-sm"
                    />
                </div>
                <div className="flex flex-col gap-1">
                    <label className="text-xs text-muted-foreground">To</label>
                    <Input
                        type="date"
                        value={dateTo}
                        onChange={(e) => setDateTo(e.target.value)}
                        className="h-8 text-sm"
                    />
                </div>
                <Button size="sm" onClick={applyFilter} className="h-8">Filter</Button>
                <Button size="sm" variant="ghost" onClick={clearFilter} className="h-8">Clear</Button>
            </div>

            {/* Table */}
            <div className="overflow-x-auto">
                <table className="w-full text-sm">
                    <thead>
                        <tr className="border-b border-sidebar-border/50 text-left text-xs text-muted-foreground">
                            <th className="px-4 py-3 font-medium">Date</th>
                            <th className="px-4 py-3 font-medium">Time</th>
                            <th className="px-4 py-3 font-medium">Number</th>
                            <th className="px-4 py-3 font-medium">Name</th>
                            <th className="px-4 py-3 font-medium">Recording</th>
                        </tr>
                    </thead>
                    <tbody>
                        {pagination === null ? (
                            Array.from({ length: 5 }).map((_, i) => (
                                <tr key={i} className="border-b border-sidebar-border/30">
                                    {Array.from({ length: 5 }).map((_, j) => (
                                        <td key={j} className="px-4 py-3">
                                            <div className="h-4 animate-pulse rounded bg-muted" />
                                        </td>
                                    ))}
                                </tr>
                            ))
                        ) : pagination.data.length === 0 ? (
                            <tr>
                                <td colSpan={5} className="px-4 py-8 text-center text-muted-foreground">
                                    No calls found.
                                </td>
                            </tr>
                        ) : (
                            pagination.data.flatMap((call) => {
                                const rows = [
                                    <tr
                                        key={call.id}
                                        className="border-b border-sidebar-border/30 hover:bg-muted/30"
                                    >
                                        <td className="px-4 py-3 tabular-nums">{formatDate(call.called_at)}</td>
                                        <td className="px-4 py-3 tabular-nums">{formatTime(call.called_at)}</td>
                                        <td className="px-4 py-3 font-mono text-xs">{call.number}</td>
                                        <td className="px-4 py-3">{call.name}</td>
                                        <td className="px-4 py-3">
                                            <Button
                                                size="sm"
                                                variant={playingId === call.id ? 'secondary' : 'ghost'}
                                                className="h-7 px-2"
                                                onClick={() => setPlayingId(playingId === call.id ? null : call.id)}
                                            >
                                                {playingId === call.id ? <Square className="size-3" /> : <Play className="size-3" />}
                                                <span className="sr-only">{playingId === call.id ? 'Stop' : 'Play'}</span>
                                            </Button>
                                        </td>
                                    </tr>,
                                ];

                                if (playingId === call.id) {
                                    rows.push(
                                        <tr key={`${call.id}-player`} className="border-b border-sidebar-border/30">
                                            <td colSpan={5} className="p-0">
                                                <AudioPlayer filename={call.filename} />
                                            </td>
                                        </tr>,
                                    );
                                }

                                return rows;
                            })
                        )}
                    </tbody>
                </table>
            </div>

            {/* Pagination */}
            {pagination && pagination.last_page > 1 && (
                <div className="flex items-center justify-between border-t border-sidebar-border/50 px-4 py-3">
                    <p className="text-xs text-muted-foreground">
                        Page {pagination.current_page} of {pagination.last_page} &mdash; {pagination.total} total
                    </p>
                    <div className="flex gap-1">
                        <Button
                            size="sm"
                            variant="ghost"
                            className="h-7 px-2"
                            onClick={() => setPage((p) => Math.max(1, p - 1))}
                            disabled={pagination.current_page === 1}
                        >
                            <ChevronLeft className="size-4" />
                        </Button>
                        <Button
                            size="sm"
                            variant="ghost"
                            className="h-7 px-2"
                            onClick={() => setPage((p) => Math.min(pagination.last_page, p + 1))}
                            disabled={pagination.current_page === pagination.last_page}
                        >
                            <ChevronRight className="size-4" />
                        </Button>
                    </div>
                </div>
            )}
        </div>
    );
}
