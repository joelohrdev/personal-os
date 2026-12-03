import type { InertiaLinkProps } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';

export type BreadcrumbItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
};

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon | null;
    isActive?: boolean;
    /** Show in the bottom bar on small screens. */
    mobile?: boolean;
    /** Show as an icon in the dark rail beside the sidebar on wide screens. */
    rail?: boolean;
};

export type NavGroup = {
    title: string;
    items: NavItem[];
};
