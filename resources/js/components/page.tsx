import type { PropsWithChildren, ReactNode } from 'react';
import { cn } from '@/lib/utils';

export function Page({
    title,
    description,
    actions,
    wide = false,
    children,
}: PropsWithChildren<{
    title: string;
    description?: string;
    actions?: ReactNode;
    /** Use the full width of the window, for calendars and boards. */
    wide?: boolean;
}>) {
    return (
        <div
            className={cn(
                'mx-auto flex w-full flex-col gap-7 px-4 py-8 md:px-8 md:py-10',
                wide ? 'max-w-none' : 'max-w-4xl',
            )}
        >
            <header className="flex flex-wrap items-end justify-between gap-4 border-b pb-5">
                <div>
                    <h1 className="font-serif text-4xl font-normal tracking-[-0.02em] md:text-5xl">
                        {title}
                    </h1>
                    {description && (
                        <p className="mt-2 max-w-prose text-[15px] text-muted-foreground">
                            {description}
                        </p>
                    )}
                </div>
                {actions}
            </header>
            {children}
        </div>
    );
}

export function Section({
    title,
    children,
}: PropsWithChildren<{ title: string }>) {
    return (
        <section className="space-y-3">
            <h2 className="flex items-center gap-3 font-serif text-xl font-medium tracking-tight after:h-px after:flex-1 after:bg-border">
                {title}
            </h2>
            {children}
        </section>
    );
}

export function EmptyState({ children }: PropsWithChildren) {
    return (
        <p className="rounded-md border border-dashed border-input p-6 text-center font-serif text-[15px] text-muted-foreground italic">
            {children}
        </p>
    );
}
