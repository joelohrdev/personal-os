import { Head, Link, router } from '@inertiajs/react';
import { Fragment, useState } from 'react';
import { SelectField } from '@/components/form-fields';
import { EmptyState, Page, Section } from '@/components/page';
import { ViewTabs } from '@/components/view-tabs';
import { Button } from '@/components/ui/button';
import {
    daysBetween,
    entriesOn,
    EntryLink,
    EntryList,
    EntryOpener,
    EntryMarker,
    entryTint,
    timeLabel,
} from '@/features/calendar/entries';
import { DinnerDialog, DinnerSlot } from '@/features/calendar/dinners';
import type { Dinners } from '@/features/calendar/dinners';
import { EventDialog } from '@/features/calendar/event-dialog';
import {
    isMultiDay,
    LaneEntry,
    layoutLanes,
} from '@/features/calendar/week-lanes';
import { formatDate } from '@/lib/format';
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
    dinners: Dinners;
    filters: { calendar: number | null; member: number | null };
    calendars: CalendarSummary[];
    members: { id: number; name: string }[];
    canManage: boolean;
};

/** Lines of entries a month day shows before the rest fold into "N more". */
const maxMonthLanes = 4;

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
        dinners,
        filters,
        calendars,
        members,
        canManage,
    } = props;
    const [openEntry, setOpenEntry] = useState<CalendarEntry | null>(null);
    const [dinnerDay, setDinnerDay] = useState<string | null>(null);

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
    const weeks = Array.from(
        { length: Math.ceil(days.length / 7) },
        (_, week) => days.slice(week * 7, week * 7 + 7),
    );
    const weekSpanning =
        view === 'week' ? layoutLanes(entries.filter(isMultiDay), days) : [];
    const month = date.slice(0, 7);
    const isThisMonth = view === 'month' && month === today.slice(0, 7);
    const listedDays =
        view === 'agenda' || view === 'month'
            ? days.filter(
                  (day) =>
                      (view !== 'month' || day.slice(0, 7) === month) &&
                      (!isThisMonth || day >= today) &&
                      (entriesOn(entries, day).length > 0 ||
                          dinners[day] !== undefined),
              )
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
            <EntryOpener value={setOpenEntry}>
                <Page
                    wide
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
                                                    view === 'month'
                                                        ? today
                                                        : date,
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
                                <Link
                                    href={url({ date: next })}
                                    aria-label="Next"
                                >
                                    →
                                </Link>
                            </Button>
                        </div>
                        <ViewTabs
                            name="Calendar views"
                            views={views}
                            current={view}
                            href={(item) => url({ view: item })}
                            className="basis-[calc(100%+2rem)] md:basis-auto"
                        />
                    </div>

                    {(calendars.length > 0 || members.length > 0) && (
                        <div className="grid max-w-3xl gap-3 sm:grid-cols-2">
                            <SelectField
                                label="Calendar"
                                name="calendar"
                                placeholder="All calendars"
                                value={filters.calendar ?? ''}
                                options={calendars.map((calendar) => ({
                                    value: calendar.id,
                                    label: calendar.name,
                                }))}
                                onValueChange={(event) =>
                                    router.visit(url({ calendar: event }))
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
                                onValueChange={(event) =>
                                    router.visit(url({ member: event }))
                                }
                            />
                        </div>
                    )}

                    {view === 'month' && (
                        <div className="hidden overflow-hidden surface sm:block">
                            <div className="grid grid-cols-7 border-b">
                                {days.slice(0, 7).map((day) => (
                                    <div
                                        key={day}
                                        className="p-2 text-xs font-medium text-muted-foreground"
                                    >
                                        {formatDate(day, { weekday: 'short' })}
                                    </div>
                                ))}
                            </div>
                            {weeks.map((week) => {
                                const segments = layoutLanes(entries, week);
                                const laneCount =
                                    Math.max(
                                        -1,
                                        ...segments.map((s) => s.lane),
                                    ) + 1;
                                const shownLanes =
                                    laneCount > maxMonthLanes
                                        ? maxMonthLanes - 1
                                        : laneCount;

                                return (
                                    <div
                                        key={week[0]}
                                        className="grid min-h-32 grid-cols-7 gap-y-1 border-b pb-1.5 last:border-b-0"
                                        style={{
                                            gridTemplateRows: `auto repeat(${shownLanes}, auto) minmax(0, 1fr)`,
                                        }}
                                    >
                                        {week.map((day, column) => {
                                            const hidden = segments.filter(
                                                (segment) =>
                                                    segment.lane >=
                                                        shownLanes &&
                                                    segment.column <= column &&
                                                    segment.column +
                                                        segment.span >
                                                        column,
                                            ).length;

                                            return (
                                                <Fragment key={day}>
                                                    <div
                                                        aria-hidden
                                                        className={cn(
                                                            'border-r',
                                                            column === 6 &&
                                                                'border-r-0',
                                                            day.slice(0, 7) !==
                                                                date.slice(
                                                                    0,
                                                                    7,
                                                                ) &&
                                                                'bg-muted/40',
                                                        )}
                                                        style={{
                                                            gridColumn:
                                                                column + 1,
                                                            gridRow: '1 / -1',
                                                        }}
                                                    />
                                                    <Link
                                                        href={url({
                                                            view: 'day',
                                                            date: day,
                                                        })}
                                                        aria-label={formatDate(
                                                            day,
                                                            longDay,
                                                        )}
                                                        className={cn(
                                                            'relative z-10 mx-1.5 mt-1.5 inline-flex size-6 items-center justify-center justify-self-start rounded-full text-xs',
                                                            day === today &&
                                                                'bg-primary text-primary-foreground',
                                                        )}
                                                        style={{
                                                            gridColumn:
                                                                column + 1,
                                                            gridRow: 1,
                                                        }}
                                                    >
                                                        {Number(day.slice(8))}
                                                    </Link>
                                                    {dinners[day] && (
                                                        <DinnerSlot
                                                            day={day}
                                                            dinner={
                                                                dinners[day]
                                                            }
                                                            onEdit={
                                                                setDinnerDay
                                                            }
                                                            className="relative z-10 mt-1.5 mr-1.5 ml-9 self-center px-1 py-0.5 text-[11px]"
                                                            style={{
                                                                gridColumn:
                                                                    column + 1,
                                                                gridRow: 1,
                                                            }}
                                                        />
                                                    )}
                                                    {hidden > 0 && (
                                                        <Link
                                                            href={url({
                                                                view: 'day',
                                                                date: day,
                                                            })}
                                                            className="relative z-10 mx-1.5 self-start text-xs text-muted-foreground underline"
                                                            style={{
                                                                gridColumn:
                                                                    column + 1,
                                                                gridRow:
                                                                    shownLanes +
                                                                    2,
                                                            }}
                                                        >
                                                            {hidden} more
                                                        </Link>
                                                    )}
                                                </Fragment>
                                            );
                                        })}
                                        {segments
                                            .filter(
                                                (segment) =>
                                                    segment.lane < shownLanes,
                                            )
                                            .map((segment) => (
                                                <LaneEntry
                                                    key={segment.entry.key}
                                                    segment={segment}
                                                    row={segment.lane + 2}
                                                />
                                            ))}
                                    </div>
                                );
                            })}
                        </div>
                    )}

                    {view === 'week' && (
                        <div className="hidden overflow-hidden surface sm:block">
                            <div className="grid grid-cols-7 border-b">
                                {days.map((day) => (
                                    <Link
                                        key={day}
                                        href={url({ view: 'day', date: day })}
                                        aria-label={formatDate(day, longDay)}
                                        className={cn(
                                            'flex items-baseline gap-2 border-r px-2 py-2 last:border-r-0 hover:bg-accent',
                                            day === today && 'bg-accent/40',
                                        )}
                                    >
                                        <span className="eyebrow text-muted-foreground">
                                            {formatDate(day, {
                                                weekday: 'short',
                                            })}
                                        </span>
                                        <span
                                            className={cn(
                                                'inline-flex size-7 items-center justify-center rounded-full font-serif text-lg',
                                                day === today &&
                                                    'bg-primary text-primary-foreground',
                                            )}
                                        >
                                            {Number(day.slice(8))}
                                        </span>
                                    </Link>
                                ))}
                            </div>
                            <div className="grid grid-cols-7 border-b">
                                {days.map((day) => (
                                    <div
                                        key={day}
                                        className={cn(
                                            'min-w-0 border-r p-1 last:border-r-0',
                                            day === today && 'bg-accent/40',
                                        )}
                                    >
                                        <DinnerSlot
                                            day={day}
                                            dinner={dinners[day]}
                                            onEdit={setDinnerDay}
                                            className="w-full px-1.5 py-1"
                                        />
                                    </div>
                                ))}
                            </div>
                            {weekSpanning.length > 0 && (
                                <div className="grid grid-cols-7 gap-y-1 border-b py-1.5">
                                    {weekSpanning.map((segment) => (
                                        <LaneEntry
                                            key={segment.entry.key}
                                            segment={segment}
                                            row={segment.lane + 1}
                                        />
                                    ))}
                                </div>
                            )}
                            <div className="grid grid-cols-7">
                                {days.map((day) => (
                                    <div
                                        key={day}
                                        className={cn(
                                            'flex min-h-[24rem] min-w-0 flex-col gap-1.5 border-r p-1.5 last:border-r-0',
                                            day === today && 'bg-accent/40',
                                        )}
                                    >
                                        {entriesOn(entries, day)
                                            .filter(
                                                (entry) => !isMultiDay(entry),
                                            )
                                            .map((entry) => (
                                                <EntryLink
                                                    key={entry.key}
                                                    entry={entry}
                                                    className="block w-full rounded-md px-2 py-1.5 text-xs leading-snug hover:brightness-95 dark:hover:brightness-125"
                                                    style={entryTint(entry)}
                                                >
                                                    <span className="flex items-center gap-1 font-mono text-[10.5px] opacity-80">
                                                        {entry.kind !==
                                                            'event' && (
                                                            <EntryMarker
                                                                entry={entry}
                                                            />
                                                        )}
                                                        {timeLabel(entry, day)}
                                                    </span>
                                                    <span className="mt-0.5 block font-medium break-words">
                                                        {entry.title}
                                                    </span>
                                                    {(entry.location ||
                                                        entry.people.length >
                                                            0) && (
                                                        <span className="mt-0.5 block break-words opacity-75">
                                                            {[
                                                                entry.location,
                                                                entry.people.join(
                                                                    ', ',
                                                                ),
                                                            ]
                                                                .filter(Boolean)
                                                                .join(' · ')}
                                                        </span>
                                                    )}
                                                </EntryLink>
                                            ))}
                                    </div>
                                ))}
                            </div>
                        </div>
                    )}

                    <div
                        className={cn(
                            'flex flex-col gap-4',
                            (view === 'month' || view === 'week') &&
                                'sm:hidden',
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
                                    <DinnerSlot
                                        day={day}
                                        dinner={dinners[day]}
                                        onEdit={setDinnerDay}
                                        className="-mx-1.5 -mt-1 mb-1 px-1.5 py-1 text-sm"
                                    />
                                    {dayEntries.length === 0 ? (
                                        <p className="text-sm text-muted-foreground">
                                            Nothing scheduled.
                                        </p>
                                    ) : (
                                        <EntryList
                                            entries={dayEntries}
                                            day={day}
                                        />
                                    )}
                                </Section>
                            );
                        })}
                    </div>
                </Page>
            </EntryOpener>
            <EventDialog
                entry={openEntry}
                canEdit={canManage}
                onClose={() => setOpenEntry(null)}
            />
            <DinnerDialog
                day={dinnerDay}
                dinner={dinnerDay ? dinners[dinnerDay] : undefined}
                onClose={() => setDinnerDay(null)}
            />
        </>
    );
}

CalendarIndex.layout = { breadcrumbs: [{ title: 'Calendar', href: index() }] };
