import { router, usePage } from '@inertiajs/react';
import { HardDrive, RefreshCw, SwitchCamera } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { select, refresh } from '@/routes/drive';

interface SharedProps {
    selected_drive: { path: string } | null;
    [key: string]: unknown;
}

export function DriveSwitcher() {
    const { selected_drive } = usePage<SharedProps>().props;

    if (!selected_drive) {
        return null;
    }

    function handleSwitch() {
        router.visit(select.url());
    }

    function handleRefresh() {
        router.post(refresh.url());
    }

    return (
        <div className="flex items-center gap-2 text-sm text-muted-foreground">
            <HardDrive className="size-4" />
            <span className="hidden max-w-[160px] truncate md:inline">{selected_drive.path.split('/').pop()}</span>
            <Button variant="ghost" size="sm" onClick={handleSwitch} className="h-7 px-2 text-xs">
                <SwitchCamera className="size-3" />
                <span className="hidden sm:inline">Switch</span>
            </Button>
            <Button variant="ghost" size="sm" onClick={handleRefresh} className="h-7 px-2 text-xs">
                <RefreshCw className="size-3" />
                <span className="hidden sm:inline">Refresh</span>
            </Button>
        </div>
    );
}
