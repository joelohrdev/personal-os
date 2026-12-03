import {
    Palette,
    Settings,
    ShieldCheck,
    Sun,
    House,
    Users,
    ListTodo,
    Inbox,
    CalendarDays,
    NotebookPen,
    CalendarCheck,
    Wrench,
    Target,
    FolderKanban,
    Repeat,
    BookOpen,
    Lightbulb,
    CalendarRange,
    ChartLine,
    Package,
    FileText,
    PiggyBank,
    Receipt,
    ShoppingCart,
    Sparkles,
    UtensilsCrossed,
} from 'lucide-react';
import { index as tasks } from '@/routes/tasks';
import { index as assistant } from '@/routes/assistant';
import { show as briefing } from '@/routes/briefings';
import { index as inbox } from '@/routes/inbox';
import { index as calendar } from '@/routes/calendar';
import { index as insights } from '@/routes/insights';
import { index as reviews, monthly, weekly } from '@/routes/reviews';
import { index as maintenance } from '@/routes/maintenance';
import { index as goals } from '@/routes/goals';
import { index as projects } from '@/routes/projects';
import { index as assets } from '@/routes/assets';
import { index as documents } from '@/routes/documents';
import { index as bills } from '@/routes/bills';
import { index as meals } from '@/routes/meals';
import { index as shopping } from '@/routes/shopping';
import { index as savings } from '@/routes/savings';
import { index as habits } from '@/routes/habits';
import { index as journal } from '@/routes/journal';
import { index as learning } from '@/routes/learning';
import { index as family } from '@/routes/family';
import { edit as appearance } from '@/routes/appearance';
import { dashboard } from '@/routes';
import { edit as household } from '@/routes/household';
import { edit as profile } from '@/routes/profile';
import { edit as security } from '@/routes/security';
import type { NavGroup, NavItem } from '@/types';

/**
 * The single source of navigation for the sidebar, mobile bar and command
 * palette. Only add a module once it works.
 */
export const navigationGroups: NavGroup[] = [
    {
        title: 'Workspace',
        items: [
            {
                title: 'Today',
                href: dashboard(),
                icon: Sun,
                mobile: true,
                rail: true,
            },
            {
                title: 'Inbox',
                href: inbox(),
                icon: Inbox,
                mobile: true,
                rail: true,
            },
            {
                title: 'Calendar',
                href: calendar(),
                icon: CalendarDays,
                mobile: true,
                rail: true,
            },
            {
                title: 'Tasks',
                href: tasks(),
                icon: ListTodo,
                mobile: true,
                rail: true,
            },
        ],
    },
    {
        title: 'My life',
        items: [
            { title: 'Family', href: family(), icon: Users },
            { title: 'Goals', href: goals(), icon: Target, rail: true },
            { title: 'Projects', href: projects(), icon: FolderKanban },
            { title: 'Habits', href: habits(), icon: Repeat },
            { title: 'Assets', href: assets(), icon: Package },
            { title: 'Documents', href: documents(), icon: FileText },
            { title: 'Meals', href: meals(), icon: UtensilsCrossed },
            { title: 'Shopping', href: shopping(), icon: ShoppingCart },
            { title: 'Bills', href: bills(), icon: Receipt },
            { title: 'Savings', href: savings(), icon: PiggyBank },
            { title: 'Maintenance', href: maintenance(), icon: Wrench },
        ],
    },
    {
        title: 'Reflection',
        items: [
            { title: 'Daily review', href: reviews(), icon: NotebookPen },
            { title: 'Weekly review', href: weekly(), icon: CalendarCheck },
            { title: 'Monthly review', href: monthly(), icon: CalendarRange },
            { title: 'Insights', href: insights(), icon: ChartLine },
            { title: 'Journal', href: journal(), icon: BookOpen, rail: true },
            { title: 'Learning', href: learning(), icon: Lightbulb },
        ],
    },
    {
        title: 'Resources',
        items: [
            {
                title: 'Assistant',
                href: assistant(),
                icon: Sparkles,
                rail: true,
            },
            {
                title: 'Settings',
                href: profile(),
                icon: Settings,
                mobile: true,
            },
        ],
    },
];

/** Destinations reachable from the command palette but not listed in the sidebar. */
export const extraCommands: NavItem[] = [
    { title: 'Briefing', href: briefing('daily'), icon: Sparkles },
    { title: 'Household settings', href: household(), icon: House },
    { title: 'Security settings', href: security(), icon: ShieldCheck },
    { title: 'Appearance settings', href: appearance(), icon: Palette },
];
