import { Form, Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import CalendarEventController from '@/actions/App/Domains/Calendar/Http/Controllers/CalendarEventController';
import TaskController from '@/actions/App/Domains/Tasks/Http/Controllers/TaskController';
import { DeleteButton } from '@/components/delete-button';
import InputError from '@/components/input-error';
import { Page, Section } from '@/components/page';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { EventFields } from '@/features/calendar/event-fields';
import { ReminderPanel } from '@/features/reminders/reminder-panel';
import { formatDate, label } from '@/lib/format';
import { index } from '@/routes/calendar';
import { destroy } from '@/routes/calendar/events';
import { destroy as cancelOccurrence } from '@/routes/calendar/events/occurrences';
import { show as showTask } from '@/routes/tasks';
import type { CalendarEventForm, CalendarSummary, Reminder } from '@/types';

type Props = {
    event: CalendarEventForm;
    occurrence: string | null;
    overlaps: {
        key: string;
        title: string;
        start_time: string | null;
        end_time: string | null;
    }[];
    freeSlot: string | null;
    tasks: { id: number; title: string; status: string }[];
    timezones: string[];
    categories: string[];
    calendars: CalendarSummary[];
    members: { id: number; name: string }[];
    reminders: Reminder[];
    reminderPresets: { label: string; value: string }[];
    canManage: boolean;
};

export default function CalendarEventShow({
    event,
    occurrence,
    overlaps,
    freeSlot,
    tasks,
    timezones,
    categories,
    calendars,
    members,
    reminders,
    reminderPresets,
    canManage,
}: Props) {
    const recurring = event.repeat !== null;
    const [scope, setScope] = useState<'this' | 'all'>(
        recurring ? 'this' : 'all',
    );

    return (
        <>
            <Head title={event.title} />
            <Page
                title={event.title}
                description={
                    recurring && occurrence
                        ? `Repeating event · ${formatDate(occurrence, { weekday: 'long', month: 'long', day: 'numeric' })}`
                        : undefined
                }
                actions={
                    canManage && (
                        <div className="flex gap-2">
                            {recurring && occurrence && (
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    onClick={() =>
                                        router.delete(
                                            cancelOccurrence.url({
                                                event: event.id,
                                                occurrence,
                                            }),
                                        )
                                    }
                                >
                                    Skip this occurrence
                                </Button>
                            )}
                            <DeleteButton
                                href={destroy(event.id)}
                                title={
                                    recurring
                                        ? 'Delete the whole series?'
                                        : 'Delete this event?'
                                }
                                description="Linked tasks are kept without the event."
                            />
                        </div>
                    )
                }
            >
                {overlaps.length > 0 && (
                    <Alert>
                        <AlertTitle>Overlaps with other events</AlertTitle>
                        <AlertDescription>
                            {overlaps
                                .map(
                                    (other) =>
                                        `${other.title} (${other.start_time}–${other.end_time})`,
                                )
                                .join(', ')}
                            .
                            {freeSlot &&
                                ` The first free time that day is ${freeSlot}.`}
                        </AlertDescription>
                    </Alert>
                )}

                {recurring && canManage && (
                    <fieldset className="flex gap-4 text-sm">
                        <legend className="sr-only">Apply changes to</legend>
                        <label className="flex items-center gap-2">
                            <input
                                type="radio"
                                name="scope-choice"
                                checked={scope === 'this'}
                                onChange={() => setScope('this')}
                            />
                            This occurrence only
                        </label>
                        <label className="flex items-center gap-2">
                            <input
                                type="radio"
                                name="scope-choice"
                                checked={scope === 'all'}
                                onChange={() => setScope('all')}
                            />
                            Every occurrence
                        </label>
                    </fieldset>
                )}

                <Form
                    key={`${event.id}-${occurrence}-${scope}`}
                    {...CalendarEventController.update.form(event.id)}
                    options={{ preserveScroll: true }}
                >
                    {({ errors, processing }) => (
                        <fieldset disabled={!canManage} className="space-y-4">
                            <input type="hidden" name="scope" value={scope} />
                            {occurrence && (
                                <input
                                    type="hidden"
                                    name="occurrence"
                                    value={occurrence}
                                />
                            )}
                            <EventFields
                                event={event}
                                date={event.start_date}
                                timezone={event.timezone}
                                timezones={timezones}
                                categories={categories}
                                calendars={calendars}
                                members={members}
                                errors={errors}
                                oneOccurrence={scope === 'this'}
                            />
                            {scope === 'this' && recurring && (
                                <p className="text-sm text-muted-foreground">
                                    Only the title, times, location and notes
                                    change for this occurrence.
                                </p>
                            )}
                            {canManage && (
                                <Button
                                    disabled={processing}
                                    data-test="save-event-button"
                                >
                                    Save
                                </Button>
                            )}
                        </fieldset>
                    )}
                </Form>

                <Section title="Preparation and follow-up tasks">
                    {tasks.length > 0 && (
                        <ul className="divide-y rounded-lg border">
                            {tasks.map((task) => (
                                <li key={task.id}>
                                    <Link
                                        href={showTask(task.id)}
                                        className="flex justify-between p-3 text-sm hover:bg-accent"
                                    >
                                        <span>{task.title}</span>
                                        <span className="text-muted-foreground">
                                            {label(task.status)}
                                        </span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                    {canManage && (
                        <Form
                            {...TaskController.store.form()}
                            resetOnSuccess
                            options={{ preserveScroll: true }}
                        >
                            {({ errors, processing }) => (
                                <>
                                    <div className="flex gap-2">
                                        <input
                                            type="hidden"
                                            name="event_id"
                                            value={event.id}
                                        />
                                        <Input
                                            name="title"
                                            required
                                            aria-label="New task for this event"
                                            placeholder="New task…"
                                        />
                                        <Button
                                            variant="secondary"
                                            disabled={processing}
                                        >
                                            Add
                                        </Button>
                                    </div>
                                    <InputError
                                        message={
                                            errors.title ?? errors.event_id
                                        }
                                    />
                                </>
                            )}
                        </Form>
                    )}
                </Section>

                <ReminderPanel
                    subjectType="event"
                    subjectId={event.id}
                    reminders={reminders}
                    presets={reminderPresets}
                />
            </Page>
        </>
    );
}

CalendarEventShow.layout = {
    breadcrumbs: [{ title: 'Calendar', href: index() }],
};
