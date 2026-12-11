import { Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { openQuickCapture } from '@/features/inbox/quick-capture';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { navigationGroups } from '@/lib/navigation';
import { cn } from '@/lib/utils';

export function MobileNav() {
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const items = navigationGroups
        .flatMap((group) => group.items)
        .filter((item) => item.mobile !== undefined)
        .sort((a, b) => (a.mobile ?? 0) - (b.mobile ?? 0));

    return (
        <nav
            aria-label="Primary"
            className="fixed inset-x-0 bottom-0 z-20 flex border-t bg-background pt-1.5 pr-[max(0.75rem,env(safe-area-inset-right))] pb-[max(0.5rem,env(safe-area-inset-bottom))] pl-[max(0.75rem,env(safe-area-inset-left))] md:hidden"
        >
            {items.map((item) => {
                const active = isCurrentOrParentUrl(item.href);

                return (
                    <Link
                        key={item.title}
                        href={item.href}
                        aria-current={active ? 'page' : undefined}
                        className={cn(
                            'group flex min-w-0 flex-1 flex-col items-center gap-1 py-0.5 text-[11px] text-muted-foreground',
                            active && 'font-semibold text-foreground',
                        )}
                    >
                        <span
                            className={cn(
                                'flex h-7 w-12 items-center justify-center rounded-full transition-colors',
                                active && 'bg-brand/15 text-brand',
                            )}
                        >
                            {item.icon && <item.icon className="size-5" />}
                        </span>
                        <span className="max-w-full truncate">
                            {item.title}
                        </span>
                    </Link>
                );
            })}
            <button
                type="button"
                onClick={openQuickCapture}
                className="flex min-w-0 flex-1 flex-col items-center gap-1 py-0.5 text-[11px] text-muted-foreground"
            >
                <span className="flex h-7 w-12 items-center justify-center rounded-full">
                    <Plus className="size-5" />
                </span>
                <span className="max-w-full truncate">Capture</span>
            </button>
        </nav>
    );
}
