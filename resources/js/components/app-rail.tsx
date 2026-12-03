import { Link } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { navigationGroups } from '@/lib/navigation';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

const railItems = navigationGroups
    .flatMap((group) => group.items)
    .filter((item) => item.rail);

const settingsItem = navigationGroups
    .flatMap((group) => group.items)
    .find((item) => item.title === 'Settings');

/**
 * The dark icon rail beside the sidebar: the most used destinations, one click away.
 */
export function AppRail() {
    return (
        <nav
            aria-label="Shortcuts"
            className="flex w-14 shrink-0 flex-col items-center gap-1.5 rounded-[1.375rem] bg-linear-to-b from-rail to-rail/92 py-3 text-rail-foreground shadow-[inset_0_1px_0_oklch(1_0_0/0.08),0_10px_30px_-10px_oklch(0_0_0/0.45)] dark:ring-1 dark:ring-white/8"
        >
            <Link
                href={dashboard()}
                prefetch
                aria-label="Today"
                className="mb-2 flex size-10 items-center justify-center rounded-2xl bg-white/10 ring-1 ring-white/10"
            >
                <AppLogoIcon className="size-5 fill-current" />
            </Link>

            {railItems.map((item) => (
                <RailLink key={item.title} item={item} />
            ))}

            {settingsItem && (
                <div className="mt-auto">
                    <RailLink item={settingsItem} />
                </div>
            )}
        </nav>
    );
}

function RailLink({ item }: { item: NavItem }) {
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const isActive = isCurrentOrParentUrl(item.href);

    return (
        <Tooltip>
            <TooltipTrigger asChild>
                <Link
                    href={item.href}
                    prefetch
                    aria-label={item.title}
                    aria-current={isActive ? 'page' : undefined}
                    className={cn(
                        'relative flex size-10 items-center justify-center rounded-xl text-rail-foreground/55 transition-colors hover:bg-white/8 hover:text-rail-foreground focus-visible:ring-2 focus-visible:ring-brand focus-visible:outline-none',
                        isActive &&
                            'bg-white/14 text-rail-foreground shadow-[inset_0_1px_0_oklch(1_0_0/0.12)] before:absolute before:top-1/2 before:-left-3 before:h-4 before:w-1 before:-translate-y-1/2 before:rounded-full before:bg-brand',
                    )}
                >
                    {item.icon && <item.icon className="size-[18px]" />}
                </Link>
            </TooltipTrigger>
            <TooltipContent side="right">{item.title}</TooltipContent>
        </Tooltip>
    );
}
