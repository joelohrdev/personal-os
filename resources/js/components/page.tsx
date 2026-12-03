import type { PropsWithChildren, ReactNode } from 'react';

export function Page({
    title,
    description,
    actions,
    children,
}: PropsWithChildren<{
    title: string;
    description?: string;
    actions?: ReactNode;
}>) {
    return (
        <div className="mx-auto flex w-full max-w-5xl flex-col gap-6 px-4 pt-2 pb-6 md:px-8 md:pb-10">
            <header className="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 className="text-3xl font-normal tracking-[-0.025em] md:text-4xl">
                        {title}
                    </h1>
                    {description && (
                        <p className="mt-1.5 text-sm text-muted-foreground">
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
            <h2 className="eyebrow text-muted-foreground">{title}</h2>
            {children}
        </section>
    );
}

export function EmptyState({ children }: PropsWithChildren) {
    return (
        <p className="rounded-[calc(var(--radius)+6px)] border border-dashed border-input bg-card/50 p-8 text-center text-sm text-muted-foreground">
            {children}
        </p>
    );
}
