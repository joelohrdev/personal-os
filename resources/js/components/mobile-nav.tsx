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
        .filter((item) => item.mobile);

    return (
        <nav
            aria-label="Primary"
            className="fixed inset-x-0 bottom-0 z-20 flex border-t bg-background pb-[env(safe-area-inset-bottom)] md:hidden"
        >
            {items.map((item) => (
                <Link
                    key={item.title}
                    href={item.href}
                    aria-current={
                        isCurrentOrParentUrl(item.href) ? 'page' : undefined
                    }
                    className={cn(
                        'flex min-h-14 flex-1 flex-col items-center justify-center gap-1 text-xs text-muted-foreground',
                        isCurrentOrParentUrl(item.href) &&
                            'font-medium text-foreground',
                    )}
                >
                    {item.icon && <item.icon className="size-5" />}
                    {item.title}
                </Link>
            ))}
            <button
                type="button"
                onClick={openQuickCapture}
                className="flex min-h-14 flex-1 flex-col items-center justify-center gap-1 text-xs text-muted-foreground"
            >
                <Plus className="size-5" />
                Capture
            </button>
        </nav>
    );
}
