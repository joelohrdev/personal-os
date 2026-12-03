import { Head, Link, router } from '@inertiajs/react';
import { SelectField } from '@/components/form-fields';
import { EmptyState, Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import {
    daysBetween,
    entriesOn,
    EntryList,
    EntryMarker,
    entryHref,
} from '@/features/calendar/entries';
import { formatDate, label } from '@/lib/format';
import { cn } from '@/lib/utils';
import { index } from '@/routes/calendar';
import { create } from '@/routes/calendar/events';
import { index as calendarSettings } from '@/routes/calendars';
import type { CalendarEntry, CalendarSummary } from '@/types';

type Props = {
    view: string;
    views: string[];
    date: string;
    today: string;
    from: string;
    to: string;
    previous: string;
    next: string;
    timezone: string;
    entries: CalendarEntry[];
    filters: { calendar: number | null; member: number | null };
    calendars: CalendarSummary[];
    members: { id: number; name: string }[];
    canManage: boolean;
};

const longDay: Intl.DateTimeFormatOptions = {
    weekday: 'long',
    month: 'short',
    day: 'numeric',
};

export default function CalendarIndex(props: Props) {
    const {
        view,
        views,
        date,
        today,
        from,
        to,
        previous,
        next,
        timezone,
        entries,
        filters,
        calendars,
        members,
        canManage,
    } = props;

    const url = (
        changes: Partial<{
            view: string;
            date: string;
            calendar: number | string | null;
            member: number | string | null;
        }>,
    ) => {
        const query = { view, date, ...filters, ...changes };

        return index({
            query: {
                view: query.view,
                date: query.date,
                calendar: query.calendar || undefined,
                member: query.member || undefined,
            },
        });
    };

    const days = daysBetween(from, to);
    const listedDays =
        view === 'agenda' || view === 'month'
            ? days.filter((day) => entriesOn(entries, day).length > 0)
            : days;
    const heading =
        view === 'month'
            ? formatDate(date, { month: 'long', year: 'numeric' })
            : view === 'day'
              ? formatDate(date, { ...longDay, year: 'numeric' })
              : `${formatDate(from)} – ${formatDate(to)}`;

    return (
        <>
            <Head title="Calendar" />
            <Page
                title={heading}
                description={`Times shown in ${timezone}`}
                actions={
                    <div className="flex gap-2">
                        <Button asChild variant="ghost">
                            <Link href={calendarSettings()}>Calendars</Link>
                        </Button>
                        {canManage && (
                            <Button asChild>
                                <Link
                                    href={create({
                                        query: {
                                            date:
                                                view === 'month' ? today : date,
                                        },
                                    })}
                                >
                                    New event
                                </Link>
                            </Button>
                        )}
                    </div>
                }
            >
                <div className="flex flex-wrap items-end justify-between gap-3">
                    <div className="flex gap-1">
                        <Button asChild variant="outline" size="sm">
                            <Link
                                href={url({ date: previous })}
                                aria-label="Previous"
                            >
                                ←
                            </Link>
                        </Button>
                        <Button asChild variant="outline" size="sm">
                            <Link href={url({ date: today })}>Today</Link>
                        </Button>
                        <Button asChild variant="outline" size="sm">
                            <Link href={url({ date: next })} aria-label="Next">
                                →
                            </Link>
                        </Button>
                    </div>
                    <nav
                        aria-label="Calendar views"
                        className="flex w-fit flex-wrap gap-0.5 rounded-[1.25rem] bg-secondary p-1 ring-1 ring-border/60 ring-inset"
                    >
                        {views.map((item) => (
                            <Button
                                key={item}
                                asChild
                                size="sm"
                                variant={item === view ? 'outline' : 'ghost'}
                            >
                                <Link
                                    href={url({ view: item })}
                                    aria-current={
                                        item === view ? 'page' : undefined
                                    }
                                >
                                    {label(item)}
                                </Link>
                            </Button>
                        ))}
                    </nav>
                </div>

                {(calendars.length > 0 || members.length > 0) && (
                    <div className="grid gap-3 sm:grid-cols-2">
                        <SelectField
                            label="Calendar"
                            name="calendar"
                            placeholder="All calendars"
                            value={filters.calendar ?? ''}
                            options={calendars.map((calendar) => ({
                                value: calendar.id,
                                label: calendar.name,
                            }))}
                            onChange={(event) =>
                                router.visit(
                                    url({ calendar: event.target.value }),
                                )
                            }
                        />
                        <SelectField
                            label="Person"
                            name="member"
                            placeholder="Everyone"
                            value={filters.member ?? ''}
                            options={members.map((member) => ({
                                value: member.id,
                                label: member.name,
                            }))}
                            onChange={(event) =>
                                router.visit(
                                    url({ member: event.target.value }),
                                )
                            }
                        />
                    </div>
                )}

                {view === 'month' && (
                    <div className="hidden grid-cols-7 overflow-hidden surface sm:grid">
                        {days.slice(0, 7).map((day) => (
                            <div
                                key={day}
                                className="border-b p-2 text-xs font-medium text-muted-foreground"
                            >
                                {formatDate(day, { weekday: 'short' })}
                            </div>
                        ))}
                        {days.map((day) => {
                            const dayEntries = entriesOn(entries, day);

                            return (
                                <div
                                    key={day}
                                    className={cn(
                                        'min-h-24 min-w-0 space-y-1 border-r border-b p-1 [&:nth-child(7n)]:border-r-0',
                                        day.slice(0, 7) !== date.slice(0, 7) &&
                                            'bg-muted/40',
                                    )}
                                >
                                    <Link
                                        href={url({ view: 'day', date: day })}
                                        aria-label={formatDate(day, longDay)}
                                        className={cn(
                                            'inline-flex size-6 items-center justify-center rounded-full text-xs',
                                            day === today &&
                                                'bg-primary text-primary-foreground',
                                        )}
                                    >
                                        {Number(day.slice(8))}
                                    </Link>
                                    {dayEntries.slice(0, 3).map((entry) => (
                                        <Link
                                            key={entry.key}
                                            href={entryHref(entry)}
                                            className="flex items-center gap-1 rounded px-1 text-xs hover:bg-accent"
                                        >
                                            <EntryMarker entry={entry} />
                                            <span className="truncate">
                                                {entry.start_date === day &&
                                                entry.start_time
                                                    ? `${entry.start_time} `
                                                    : ''}
                                                {entry.title}
                                            </span>
                                        </Link>
                                    ))}
                                    {dayEntries.length > 3 && (
                                        <Link
                                            href={url({
                                                view: 'day',
                                                date: day,
                                            })}
                                            className="px-1 text-xs underline"
                                        >
                                            {dayEntries.length - 3} more
                                        </Link>
                                    )}
                                </div>
                            );
                        })}
                    </div>
                )}

                <div
                    className={cn(
                        'flex flex-col gap-4',
                        view === 'month' && 'sm:hidden',
                    )}
                >
                    {listedDays.length === 0 && (
                        <EmptyState>
                            Nothing scheduled in this period.
                        </EmptyState>
                    )}
                    {listedDays.map((day) => {
                        const dayEntries = entriesOn(entries, day);

                        return (
                            <Section
                                key={day}
                                title={`${formatDate(day, longDay)}${day === today ? ' · Today' : ''}`}
                            >
                                {dayEntries.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">
                                        Nothing scheduled.
                                    </p>
                                ) : (
                                    <EntryList entries={dayEntries} day={day} />
                                )}
                            </Section>
                        );
                    })}
                </div>
            </Page>
        </>
    );
}

CalendarIndex.layout = { breadcrumbs: [{ title: 'Calendar', href: index() }] };
