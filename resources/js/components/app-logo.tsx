import { usePage } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';

export default function AppLogo() {
    const { name } = usePage().props;

    return (
        <>
            <AppLogoIcon className="size-8 shrink-0" />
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
