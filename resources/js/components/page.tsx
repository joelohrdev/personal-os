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
        <div className="mx-auto flex w-full max-w-4xl flex-col gap-6 p-4 md:p-6">
            <header className="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 className="text-xl font-semibold tracking-tight">
                        {title}
                    </h1>
                    {description && (
                        <p className="text-sm text-muted-foreground">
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
            <h2 className="text-sm font-medium">{title}</h2>
            {children}
        </section>
    );
}

export function EmptyState({ children }: PropsWithChildren) {
    return (
        <p className="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground">
            {children}
        </p>
    );
}
