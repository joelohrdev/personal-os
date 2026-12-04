import { Link } from '@inertiajs/react';
import { CalendarDays, Clock, MapPin, Repeat, Users } from 'lucide-react';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
} from '@/components/ui/dialog';
import { entryColor, entryHref } from '@/features/calendar/entries';
import { formatDate, formatTime, label } from '@/lib/format';
import type { CalendarEntry } from '@/types';

const day: Intl.DateTimeFormatOptions = {
    weekday: 'short',
    month: 'short',
    day: 'numeric',
};

/** When the event happens, e.g. "Fri, Dec 4 · 5:40 PM – 8:30 PM" or "Fri, Dec 18 – Tue, Dec 22". */
export function eventWhen(entry: CalendarEntry): string {
    const sameDay = entry.start_date === entry.end_date;

    if (entry.all_day || !entry.start_time) {
        return sameDay
            ? `${formatDate(entry.start_date, day)} · All day`
            : `${formatDate(entry.start_date, day)} – ${formatDate(entry.end_date, day)}`;
    }

    return sameDay
        ? `${formatDate(entry.start_date, day)} · ${formatTime(entry.start_time)} – ${formatTime(entry.end_time)}`
        : `${formatDate(entry.start_date, day)}, ${formatTime(entry.start_time)} – ${formatDate(entry.end_date, day)}, ${formatTime(entry.end_time)}`;
}

function Detail({ icon, children }: { icon: ReactNode; children: ReactNode }) {
    return (
        <div className="flex gap-3 text-sm">
            <span className="mt-0.5 shrink-0 text-muted-foreground [&_svg]:size-4">
                {icon}
            </span>
            <div className="min-w-0 break-words">{children}</div>
        </div>
    );
}

/**
 * An event's details, opened from the calendar without leaving it. Editing happens on the
 * event's own page.
 */
export function EventDialog({
    entry,
    canEdit,
    onClose,
}: {
    entry: CalendarEntry | null;
    canEdit: boolean;
    onClose: () => void;
}) {
    return (
        <Dialog
            open={entry !== null}
            onOpenChange={(open) => !open && onClose()}
        >
            {entry && (
                <DialogContent>
                    <div className="flex items-start gap-3 pr-6">
                        <span
                            aria-hidden
                            className="mt-1.5 size-3 shrink-0 rounded-full"
                            style={{ backgroundColor: entryColor(entry) }}
                        />
                        <div className="min-w-0">
                            <DialogTitle className="font-serif text-2xl leading-tight font-normal break-words">
                                {entry.title}
                            </DialogTitle>
                            <DialogDescription>
                                {[
                                    entry.calendar,
                                    entry.category &&
                                    entry.category !== 'general'
                                        ? label(entry.category)
                                        : null,
                                ]
                                    .filter(Boolean)
                                    .join(' · ')}
                            </DialogDescription>
                        </div>
                    </div>

                    <div className="space-y-3">
                        <Detail icon={<Clock />}>{eventWhen(entry)}</Detail>
                        {entry.occurrence && (
                            <Detail icon={<Repeat />}>Repeating event</Detail>
                        )}
                        {entry.location && (
                            <Detail icon={<MapPin />}>
                                <a
                                    href={`https://maps.apple.com/?q=${encodeURIComponent(entry.location)}`}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="underline-offset-4 hover:underline"
                                >
                                    {entry.location}
                                </a>
                            </Detail>
                        )}
                        {entry.people.length > 0 && (
                            <Detail icon={<Users />}>
                                {entry.people.join(', ')}
                            </Detail>
                        )}
                        {entry.notes && (
                            <Detail icon={<CalendarDays />}>
                                <p className="whitespace-pre-wrap text-muted-foreground">
                                    {entry.notes}
                                </p>
                            </Detail>
                        )}
                    </div>

                    <DialogFooter>
                        <DialogClose asChild>
                            <Button variant="secondary">Close</Button>
                        </DialogClose>
                        <Button asChild>
                            <Link href={entryHref(entry)} onClick={onClose}>
                                {canEdit ? 'Edit' : 'Open'}
                            </Link>
                        </Button>
                    </DialogFooter>
                </DialogContent>
            )}
        </Dialog>
    );
}
