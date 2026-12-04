import { Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import { useEffect, useRef } from 'react';
import { Button } from '@/components/ui/button';
import { label } from '@/lib/format';
import { cn } from '@/lib/utils';

/**
 * A segmented row of views. On phones it stays on one line that scrolls sideways and runs
 * to the screen edges, with the chosen view scrolled into sight.
 */
export function ViewTabs({
    name,
    views,
    current,
    href,
    className,
}: {
    /** Accessible name of the row, such as "Task views". */
    name: string;
    views: string[];
    current: string;
    href: (view: string) => NonNullable<InertiaLinkProps['href']>;
    className?: string;
}) {
    const row = useRef<HTMLDivElement>(null);

    useEffect(() => {
        const frame = requestAnimationFrame(() => {
            const chosen = row.current?.querySelector<HTMLElement>(
                '[aria-current="page"]',
            );

            if (row.current && chosen) {
                row.current.scrollLeft =
                    chosen.offsetLeft -
                    row.current.clientWidth / 2 +
                    chosen.offsetWidth / 2;
            }
        });

        return () => cancelAnimationFrame(frame);
    }, [current]);

    return (
        <div
            ref={row}
            className={cn(
                'relative -mx-4 [scrollbar-width:none] overflow-x-auto px-4 md:mx-0 md:overflow-visible md:px-0 [&::-webkit-scrollbar]:hidden',
                className,
            )}
        >
            <nav
                aria-label={name}
                className="flex w-max gap-0.5 rounded-md border bg-card p-0.5 md:flex-wrap"
            >
                {views.map((view) => (
                    <Button
                        key={view}
                        asChild
                        size="sm"
                        variant={view === current ? 'secondary' : 'ghost'}
                    >
                        <Link
                            href={href(view)}
                            preserveScroll
                            aria-current={view === current ? 'page' : undefined}
                        >
                            {label(view)}
                        </Link>
                    </Button>
                ))}
            </nav>
        </div>
    );
}
