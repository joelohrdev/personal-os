import { Link } from '@inertiajs/react';
import { Cake, CalendarHeart, ListTodo } from 'lucide-react';
import { show as showEvent } from '@/routes/calendar/events';
import { index as familyIndex, show as showMember } from '@/routes/family';
import { show as showTask } from '@/routes/tasks';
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

    if (entry.all_day) {
        return 'All day';
    }

    const start = entry.start_date === day ? entry.start_time : '…';
    const end = entry.end_date === day ? entry.end_time : '…';

    return `${start} – ${end}`;
};

/** Birthdays and yearly dates: shown with their own icon and a terracotta tint so they stand out. */
export const isYearlyDate = (entry: CalendarEntry) =>
    entry.kind === 'birthday' || entry.kind === 'date';

export const entryHref = (entry: CalendarEntry) => {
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

export function EntryList({
    entries,
    day,
}: {
    entries: CalendarEntry[];
    day: string;
}) {
    return (
        <ul className="divide-y surface">
            {entries.map((entry) => (
                <li key={entry.key}>
                    <Link
                        href={entryHref(entry)}
                        className={cn(
                            'flex gap-3 p-3 text-sm hover:bg-accent',
                            isYearlyDate(entry) && 'bg-brand/8 font-medium',
                        )}
                    >
                        <span className="w-24 shrink-0 text-muted-foreground">
                            {timeLabel(entry, day)}
                        </span>
                        <span className="flex min-w-0 flex-1 flex-col">
                            <span className="flex items-center gap-2">
                                <EntryMarker entry={entry} />
                                <span className="truncate">{entry.title}</span>
                            </span>
                            <span className="text-xs text-muted-foreground">
                                {[
                                    entry.calendar,
                                    entry.location,
                                    entry.people.join(', '),
                                ]
                                    .filter(Boolean)
                                    .join(' · ')}
                            </span>
                        </span>
                    </Link>
                </li>
            ))}
        </ul>
    );
}
