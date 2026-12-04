import { Form, Head } from '@inertiajs/react';
import { AlertTriangle } from 'lucide-react';
import { useState } from 'react';
import { EmptyState, Page, Section } from '@/components/page';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { formatDate, formatTime, label } from '@/lib/format';
import { index } from '@/routes/calendar';
import { index as calendarSettings } from '@/routes/calendars';
import { confirm } from '@/routes/calendars/import';

type ImportedEvent = {
    uid: string;
    title: string;
    all_day: boolean;
    start_date: string;
    end_date: string;
    start_time: string | null;
    end_time: string | null;
    timezone: string;
    location: string | null;
    rule: string | null;
    exdates: string[];
    category: string;
    warnings: string[];
    duplicate: boolean;
};

type Props = {
    calendar: { id: number; name: string; color: string };
    token: string;
    events: ImportedEvent[];
    skipped: string[];
};

function when(event: ImportedEvent) {
    const days =
        event.start_date === event.end_date
            ? formatDate(event.start_date, {
                  year: 'numeric',
                  month: 'short',
                  day: 'numeric',
              })
            : `${formatDate(event.start_date)} – ${formatDate(event.end_date, { year: 'numeric', month: 'short', day: 'numeric' })}`;

    return event.all_day
        ? `${days}, all day`
        : `${days}, ${formatTime(event.start_time)} – ${formatTime(event.end_time)} (${event.timezone})`;
}

export default function CalendarImport({
    calendar,
    token,
    events,
    skipped,
}: Props) {
    const importable = events.filter((event) => !event.duplicate);
    const [chosen, setChosen] = useState<string[]>(
        importable.map((event) => event.uid),
    );

    const toggle = (uid: string, on: boolean) =>
        setChosen((current) =>
            on ? [...current, uid] : current.filter((value) => value !== uid),
        );

    return (
        <>
            <Head title="Review import" />
            <Page
                title={`Import into ${calendar.name}`}
                description="Nothing is added until you confirm. Events already in your calendars are skipped."
            >
                {skipped.length > 0 && (
                    <Section title="Not imported">
                        <ul className="space-y-1 text-sm text-muted-foreground">
                            {skipped.map((reason, position) => (
                                <li key={position}>{reason}</li>
                            ))}
                        </ul>
                    </Section>
                )}

                {events.length === 0 ? (
                    <EmptyState>
                        The file has no events that can be imported.
                    </EmptyState>
                ) : (
                    <Form
                        action={confirm({ calendar: calendar.id, token })}
                        className="space-y-4"
                    >
                        {({ errors, processing }) => (
                            <>
                                <ul className="divide-y surface">
                                    {events.map((event) => (
                                        <li
                                            key={event.uid}
                                            className="flex gap-3 p-3 text-sm"
                                        >
                                            <Checkbox
                                                id={`import-${event.uid}`}
                                                aria-label={`Import ${event.title}`}
                                                disabled={event.duplicate}
                                                checked={chosen.includes(
                                                    event.uid,
                                                )}
                                                onCheckedChange={(on) =>
                                                    toggle(
                                                        event.uid,
                                                        on === true,
                                                    )
                                                }
                                            />
                                            {chosen.includes(event.uid) && (
                                                <input
                                                    type="hidden"
                                                    name="uids[]"
                                                    value={event.uid}
                                                />
                                            )}
                                            <div className="min-w-0 flex-1 space-y-1">
                                                <p className="font-medium">
                                                    {event.title}{' '}
                                                    {event.duplicate && (
                                                        <Badge variant="secondary">
                                                            Already imported
                                                        </Badge>
                                                    )}
                                                    {event.rule && (
                                                        <Badge variant="outline">
                                                            Repeats
                                                        </Badge>
                                                    )}
                                                    {event.category !==
                                                        'general' && (
                                                        <Badge variant="outline">
                                                            {label(
                                                                event.category,
                                                            )}
                                                        </Badge>
                                                    )}
                                                </p>
                                                <p className="text-muted-foreground">
                                                    {when(event)}
                                                    {event.location &&
                                                        ` · ${event.location}`}
                                                </p>
                                                {event.warnings.map(
                                                    (warning) => (
                                                        <p
                                                            key={warning}
                                                            className="flex items-center gap-1 text-amber-700 dark:text-amber-400"
                                                        >
                                                            <AlertTriangle
                                                                aria-hidden
                                                                className="size-4"
                                                            />
                                                            {warning}
                                                        </p>
                                                    ),
                                                )}
                                            </div>
                                        </li>
                                    ))}
                                </ul>
                                {errors.uids && (
                                    <p className="text-sm text-destructive">
                                        Choose at least one event.
                                    </p>
                                )}
                                <div className="flex gap-2">
                                    <Button
                                        disabled={
                                            processing || chosen.length === 0
                                        }
                                    >
                                        Import {chosen.length}{' '}
                                        {chosen.length === 1
                                            ? 'event'
                                            : 'events'}
                                    </Button>
                                    <Button asChild variant="ghost">
                                        <a href={calendarSettings.url()}>
                                            Cancel
                                        </a>
                                    </Button>
                                </div>
                            </>
                        )}
                    </Form>
                )}
            </Page>
        </>
    );
}

CalendarImport.layout = {
    breadcrumbs: [
        { title: 'Calendar', href: index() },
        { title: 'Calendars', href: calendarSettings() },
    ],
};
