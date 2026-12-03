import { Breadcrumbs } from '@/components/breadcrumbs';
import { CommandPalette } from '@/components/command-palette';
import { ReminderBell } from '@/components/reminder-bell';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { QuickCaptureButton } from '@/features/inbox/quick-capture';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';

export function AppSidebarHeader({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItemType[];
}) {
    return (
        <header className="flex h-16 shrink-0 items-center gap-2 px-4 md:px-6">
            <div className="flex items-center gap-2">
                <SidebarTrigger className="-ml-1" />
                <Breadcrumbs breadcrumbs={breadcrumbs} />
            </div>
            <div className="ml-auto flex gap-2">
                <ReminderBell />
                <QuickCaptureButton />
                <CommandPalette />
            </div>
        </header>
    );
}
