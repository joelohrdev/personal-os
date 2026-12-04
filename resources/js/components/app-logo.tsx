import { usePage } from '@inertiajs/react';

export default function AppLogo() {
    const { name } = usePage().props;

    return (
        <>
            <span className="flex aspect-square size-8 shrink-0 items-center justify-center rounded-md bg-primary font-serif text-lg leading-none text-primary-foreground">
                {name.charAt(0)}
            </span>
            <span className="grid min-w-0 flex-1 text-left">
                <span className="truncate font-serif text-[17px] leading-tight font-medium tracking-tight">
                    {name}
                </span>
                <span className="truncate eyebrow text-[10px] text-muted-foreground">
                    Household almanac
                </span>
            </span>
        </>
    );
}
