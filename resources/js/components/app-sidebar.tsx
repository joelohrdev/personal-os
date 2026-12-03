import { Link } from '@inertiajs/react';
import { AppRail } from '@/components/app-rail';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
} from '@/components/ui/sidebar';
import { navigationGroups } from '@/lib/navigation';
import { dashboard } from '@/routes';

export function AppSidebar() {
    return (
        <Sidebar collapsible="icon" variant="inset">
            <div className="flex h-full gap-2">
                <AppRail />

                <div className="flex min-w-0 flex-1 flex-col overflow-hidden rounded-[1.375rem] border border-white/70 bg-sidebar shadow-[0_1px_2px_oklch(0_0_0/0.04),0_10px_30px_-12px_oklch(0_0_0/0.12)] group-data-[collapsible=icon]:hidden dark:border-white/5">
                    <SidebarHeader className="p-3">
                        <Link
                            href={dashboard()}
                            prefetch
                            className="block rounded-2xl"
                        >
                            <AppLogo />
                        </Link>
                    </SidebarHeader>

                    <SidebarContent className="[scrollbar-width:none] gap-1 pb-2 [&::-webkit-scrollbar]:hidden">
                        <NavMain groups={navigationGroups} />
                    </SidebarContent>

                    <SidebarFooter className="border-t border-sidebar-border p-2">
                        <NavUser />
                    </SidebarFooter>
                </div>
            </div>
        </Sidebar>
    );
}
