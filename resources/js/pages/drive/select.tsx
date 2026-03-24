import { Head, router } from '@inertiajs/react';
import { HardDrive } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import AuthLayout from '@/layouts/auth-layout';
import { store } from '@/routes/drive';

interface Drive {
    label: string;
    path: string;
}

interface Props {
    drives: Drive[];
    source: string;
}

export default function DriveSelect({ drives, source }: Props) {
    function selectDrive(drive: Drive) {
        router.post(store.url(), { path: drive.path });
    }

    return (
        <AuthLayout title="Select a Drive" description="Choose the drive containing call log data to continue.">
            <Head title="Select Drive" />

            <div className="flex flex-col gap-3">
                {drives.length === 0 && (
                    <p className="text-center text-sm text-muted-foreground">No drives found. Please connect a drive and try again.</p>
                )}

                {drives.map((drive) => (
                    <button
                        key={drive.path}
                        type="button"
                        onClick={() => selectDrive(drive)}
                        className="flex items-center gap-3 rounded-lg border border-input bg-background px-4 py-3 text-left shadow-xs transition-colors hover:bg-accent hover:text-accent-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
                    >
                        <HardDrive className="size-5 shrink-0 text-muted-foreground" />
                        <div className="min-w-0 flex-1">
                            <div className="flex items-center gap-2">
                                <span className="font-medium">{drive.label}</span>
                                {source === 'dummy' && (
                                    <Badge variant="secondary" className="text-xs">
                                        Dev Only
                                    </Badge>
                                )}
                            </div>
                            <p className="truncate text-xs text-muted-foreground">{drive.path}</p>
                        </div>
                    </button>
                ))}

                {drives.length > 0 && (
                    <Button
                        variant="ghost"
                        size="sm"
                        className="mt-1"
                        onClick={() => router.reload()}
                    >
                        Refresh drives
                    </Button>
                )}
            </div>
        </AuthLayout>
    );
}
