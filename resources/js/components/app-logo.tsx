import { usePage } from '@inertiajs/react';

export default function AppLogo() {
    const { name, auth } = usePage().props;

    return (
        <span className="flex items-center gap-3 rounded-2xl border border-sidebar-border bg-card p-2 shadow-[0_1px_2px_oklch(0_0_0/0.04)]">
            <span className="flex size-9 shrink-0 items-center justify-center rounded-xl bg-linear-to-b from-neutral-700 to-neutral-950 text-sm font-semibold text-white shadow-[inset_0_1px_0_oklch(1_0_0/0.15)]">
                {name.charAt(0)}
            </span>
            <span className="grid min-w-0 flex-1 text-left">
                <span className="truncate text-sm leading-tight font-semibold">
                    {name}
                </span>
                {auth.user && (
                    <span className="truncate text-xs text-muted-foreground">
                        {auth.user.name}
                    </span>
                )}
            </span>
        </span>
    );
}
