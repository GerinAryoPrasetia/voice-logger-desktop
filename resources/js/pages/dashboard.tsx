import { Head } from '@inertiajs/react';
import { CallLogTable } from '@/components/calls/call-log-table';
import { CallVolumeChart } from '@/components/stats/call-volume-chart';
import { StatsBar } from '@/components/stats/stats-bar';
import { TopCallers } from '@/components/stats/top-callers';
import AppLayout from '@/layouts/app-layout';
import { dashboard } from '@/routes';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
    },
];

interface Props {
    selected_drive: { path: string; label: string } | null;
}

export default function Dashboard({ selected_drive }: Props) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Dashboard" />
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto p-4">
                <StatsBar />
                <div className="grid gap-4 md:grid-cols-2">
                    <CallVolumeChart />
                    <TopCallers />
                </div>
                <CallLogTable />
            </div>
        </AppLayout>
    );
}
