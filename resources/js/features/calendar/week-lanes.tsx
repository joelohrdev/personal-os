import { Link } from '@inertiajs/react';
import { EntryMarker, entryHref, entryTint } from '@/features/calendar/entries';
import { formatTime } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { CalendarEntry } from '@/types';

/** One entry's piece within a week: which columns it covers and which line it sits on. */
export type LaneSegment = {
    entry: CalendarEntry;
    column: number;
    span: number;
    lane: number;
    continuesBefore: boolean;
    continuesAfter: boolean;
};

export const isMultiDay = (entry: CalendarEntry) =>
    entry.start_date !== entry.end_date;

/**
 * Places a week's entries on lines, the way a wall calendar does: entries that run over
 * several days come first and stretch across their days, then each day's single entries
 * fill the free spots below them.
 */
export function layoutLanes(
    entries: CalendarEntry[],
    week: string[],
): LaneSegment[] {
    const first = week[0];
    const last = week[week.length - 1];
    const pieces = entries
        .filter((entry) => entry.start_date <= last && entry.end_date >= first)
        .map((entry) => {
            const start = entry.start_date < first ? first : entry.start_date;
            const end = entry.end_date > last ? last : entry.end_date;
            const column = week.indexOf(start);

            return {
                entry,
                column,
                span: week.indexOf(end) - column + 1,
                continuesBefore: entry.start_date < first,
                continuesAfter: entry.end_date > last,
            };
        })
        .sort(
            (a, b) =>
                Number(isMultiDay(b.entry)) - Number(isMultiDay(a.entry)) ||
                a.column - b.column ||
                b.span - a.span ||
                Number(b.entry.all_day) - Number(a.entry.all_day) ||
                (a.entry.start_time ?? '').localeCompare(
                    b.entry.start_time ?? '',
                ),
        );

    const taken: boolean[][] = [];

    return pieces.map((piece) => {
        let lane = 0;

        while (
            taken[lane]?.some(
                (used, column) =>
                    used &&
                    column >= piece.column &&
                    column < piece.column + piece.span,
            )
        ) {
            lane++;
        }

        taken[lane] ??= [];

        for (
            let column = piece.column;
            column < piece.column + piece.span;
            column++
        ) {
            taken[lane][column] = true;
        }

        return { ...piece, lane };
    });
}

/**
 * A tinted chip in the entry's colour. A multi-day entry stretches across its columns and
 * keeps square ends where it carries on into the week before or after.
 */
export function LaneEntry({
    segment,
    row,
    showTime = true,
}: {
    segment: LaneSegment;
    row: number;
    showTime?: boolean;
}) {
    const { entry } = segment;
    const spans = isMultiDay(entry);

    return (
        <Link
            href={entryHref(entry)}
            title={entry.title}
            className={cn(
                'relative z-10 mx-1 flex min-w-0 items-center gap-1 rounded-md px-1.5 py-0.5 text-xs leading-snug font-medium hover:brightness-95 dark:hover:brightness-125',
                segment.continuesBefore && 'ml-0 rounded-l-none',
                segment.continuesAfter && 'mr-0 rounded-r-none',
            )}
            style={{
                ...entryTint(entry),
                gridColumn: `${segment.column + 1} / span ${segment.span}`,
                gridRow: row,
            }}
        >
            {entry.kind !== 'event' && <EntryMarker entry={entry} />}
            <span className="truncate">
                {showTime && !spans && !entry.all_day && entry.start_time && (
                    <span className="font-normal opacity-75">
                        {formatTime(entry.start_time)}{' '}
                    </span>
                )}
                {entry.title}
            </span>
        </Link>
    );
}
