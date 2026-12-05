import { Link } from '@inertiajs/react';
import { createContext, useContext } from 'react';
import type { CSSProperties, ReactNode } from 'react';
import {
    Cake,
    CalendarHeart,
    Clover,
    Compass,
    Drumstick,
    Egg,
    Flag,
    Flower2,
    Ghost,
    Gift,
    HardHat,
    Heart,
    HeartHandshake,
    Landmark,
    ListTodo,
    Medal,
    PartyPopper,
    Shirt,
    Sparkles,
    Star,
    Sunrise,
    TreePine,
    Wine,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { index as calendarIndex } from '@/routes/calendar';
import { show as showEvent } from '@/routes/calendar/events';
import { index as familyIndex, show as showMember } from '@/routes/family';
import { show as showTask } from '@/routes/tasks';
import { formatTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { CalendarEntry } from '@/types';

export const addDays = (date: string, days: number): string => {
    const next = new Date(`${date}T00:00:00Z`);
    next.setUTCDate(next.getUTCDate() + days);

    return next.toISOString().slice(0, 10);
};

export const daysBetween = (from: string, to: string): string[] => {
    const days: string[] = [];

    for (let day = from; day <= to; day = addDays(day, 1)) {
        days.push(day);
    }

    return days;
};

export const entriesOn = (entries: CalendarEntry[], day: string) =>
    entries.filter((entry) => entry.start_date <= day && entry.end_date >= day);

export const timeLabel = (entry: CalendarEntry, day: string): string => {
    if (entry.kind === 'task') {
        return 'Due';
    }

    if (entry.kind === 'birthday') {
        return 'Birthday';
    }

    if (entry.kind === 'holiday') {
        return 'Holiday';
    }

    if (entry.all_day) {
        return 'All day';
    }

    const start = entry.start_date === day ? formatTime(entry.start_time) : '…';
    const end = entry.end_date === day ? formatTime(entry.end_time) : '…';

    return `${start} – ${end}`;
};

/** Birthdays and yearly dates: shown with their own icon and a terracotta tint so they stand out. */
export const isYearlyDate = (entry: CalendarEntry) =>
    entry.kind === 'birthday' || entry.kind === 'date';

/** Warm amber, so holidays read apart from events and from terracotta birthdays. */
const holidayColor = 'oklch(0.72 0.15 70)';

/** An icon that matches each US holiday, keyed by the holiday the server sends as the category. */
const holidayIcons: Record<string, LucideIcon> = {
    'new-year': PartyPopper,
    mlk: HeartHandshake,
    valentine: Heart,
    presidents: Landmark,
    'st-patrick': Clover,
    easter: Egg,
    mother: Flower2,
    memorial: Flag,
    father: Shirt,
    juneteenth: Sunrise,
    independence: Sparkles,
    labor: HardHat,
    columbus: Compass,
    halloween: Ghost,
    veterans: Medal,
    thanksgiving: Drumstick,
    'christmas-eve': Gift,
    christmas: TreePine,
    'new-year-eve': Wine,
};

/** The colour an entry is drawn in: its calendar's colour, terracotta for birthdays and yearly dates, amber for holidays. */
export const entryColor = (entry: CalendarEntry): string => {
    if (isYearlyDate(entry)) {
        return 'var(--brand)';
    }

    if (entry.kind === 'holiday') {
        return holidayColor;
    }

    return (
        entry.color ??
        (entry.kind === 'task' ? 'var(--muted-foreground)' : 'var(--brand)')
    );
};

/** A soft background in the entry's colour with text dark enough to read in light and dark mode. */
export const entryTint = (entry: CalendarEntry): CSSProperties => {
    const color = entryColor(entry);

    return {
        backgroundColor: `color-mix(in oklab, ${color} 18%, transparent)`,
        color: `color-mix(in oklab, ${color} 55%, var(--foreground))`,
    };
};

export const entryHref = (entry: CalendarEntry) => {
    if (entry.kind === 'holiday') {
        return calendarIndex({
            query: { view: 'day', date: entry.start_date },
        });
    }

    if (isYearlyDate(entry)) {
        return entry.id > 0 ? showMember(entry.id) : familyIndex();
    }

    return entry.kind === 'task'
        ? showTask(entry.id)
        : showEvent(entry.id, {
              query: entry.occurrence ? { occurrence: entry.occurrence } : {},
          });
};

export function EntryMarker({ entry }: { entry: CalendarEntry }) {
    if (entry.kind === 'birthday') {
        return <Cake aria-hidden className="size-3.5 shrink-0 text-brand" />;
    }

    if (entry.kind === 'holiday') {
        const Icon = holidayIcons[entry.category ?? ''] ?? Star;

        return (
            <Icon
                aria-hidden
                className="size-3.5 shrink-0"
                style={{ color: holidayColor }}
            />
        );
    }

    if (entry.kind === 'date') {
        return (
            <CalendarHeart
                aria-hidden
                className="size-3.5 shrink-0 text-brand"
            />
        );
    }

    return entry.kind === 'task' ? (
        <ListTodo aria-hidden className="size-3 shrink-0" />
    ) : (
        <span
            aria-hidden
            className="size-2 shrink-0 rounded-full"
            style={{ backgroundColor: entry.color ?? undefined }}
        />
    );
}

/**
 * When a page provides this, clicking an event opens it in place (the calendar's details
 * dialog) instead of going to the event's page. Other entries always follow their link.
 */
export const EntryOpener = createContext<
    ((entry: CalendarEntry) => void) | null
>(null);

/** A link to an entry, or a button that opens an event in place when an opener is provided. */
export function EntryLink({
    entry,
    className,
    style,
    title,
    children,
}: {
    entry: CalendarEntry;
    className?: string;
    style?: CSSProperties;
    title?: string;
    children: ReactNode;
}) {
    const open = useContext(EntryOpener);

    if (open && entry.kind === 'event') {
        return (
            <button
                type="button"
                title={title}
                onClick={() => open(entry)}
                className={cn('cursor-pointer text-left', className)}
                style={style}
            >
                {children}
            </button>
        );
    }

    return (
        <Link
            href={entryHref(entry)}
            title={title}
            className={className}
            style={style}
        >
            {children}
        </Link>
    );
}

/** The calendar, place and people under an entry's title, joined with dots. */
const details = (entry: CalendarEntry): string =>
    [entry.calendar, entry.location, entry.people.join(', ')]
        .filter(Boolean)
        .join(' · ');

export function EntryList({
    entries,
    day,
}: {
    entries: CalendarEntry[];
    day: string;
}) {
    return (
        <ul className="@container divide-y surface">
            {entries.map((entry) => (
                <li key={entry.key}>
                    <EntryLink
                        entry={entry}
                        className={cn(
                            'flex w-full flex-col gap-1 p-3 text-sm hover:bg-accent @md:flex-row @md:gap-4',
                            isYearlyDate(entry) && 'bg-brand/8 font-medium',
                        )}
                    >
                        <span className="shrink-0 text-xs whitespace-nowrap text-muted-foreground tabular-nums @md:w-40 @md:text-sm">
                            {timeLabel(entry, day)}
                        </span>
                        <span className="flex min-w-0 flex-1 flex-col gap-0.5">
                            <span className="flex items-start gap-2">
                                <span className="flex h-5 w-3.5 shrink-0 items-center justify-center">
                                    <EntryMarker entry={entry} />
                                </span>
                                <span className="line-clamp-2 @md:truncate">
                                    {entry.title}
                                </span>
                            </span>
                            {details(entry) && (
                                <span className="line-clamp-2 pl-5.5 text-xs text-muted-foreground">
                                    {details(entry)}
                                </span>
                            )}
                        </span>
                    </EntryLink>
                </li>
            ))}
        </ul>
    );
}
