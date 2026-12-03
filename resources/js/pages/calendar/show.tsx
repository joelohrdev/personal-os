import { Form, Head, Link } from '@inertiajs/react';
import CalendarEventController from '@/actions/App/Domains/Calendar/Http/Controllers/CalendarEventController';
import TaskController from '@/actions/App/Domains/Tasks/Http/Controllers/TaskController';
import { DeleteButton } from '@/components/delete-button';
import InputError from '@/components/input-error';
import { Page, Section } from '@/components/page';
import { ReminderPanel } from '@/features/reminders/reminder-panel';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { EventFields } from '@/features/calendar/event-fields';
import { label } from '@/lib/format';
import { index } from '@/routes/calendar';
import { destroy } from '@/routes/calendar/events';
import { show as showTask } from '@/routes/tasks';
import type { Reminder, CalendarEventForm, CalendarSummary } from '@/types';

type Props = {
    event: CalendarEventForm;
    tasks: { id: number; title: string; status: string }[];
    timezones: string[];
    calendars: CalendarSummary[];
    members: { id: number; name: string }[];
    reminders: Reminder[];
    canManage: boolean;
};

export default function CalendarEventShow({
    event,
    tasks,
    timezones,
    calendars,
    members,
    reminders,
    canManage,
}: Props) {
    return (
        <>
            <Head title={event.title} />
            <Page
                title={event.title}
                actions={
                    canManage && (
                        <DeleteButton
                            href={destroy(event.id)}
                            title="Delete this event?"
                            description="Linked tasks are kept without the event."
                        />
                    )
                }
            >
                <Form
                    key={event.id}
                    {...CalendarEventController.update.form(event.id)}
                    options={{ preserveScroll: true }}
                >
                    {({ errors, processing }) => (
                        <fieldset disabled={!canManage} className="space-y-4">
                            <EventFields
                                event={event}
                                date={event.start_date}
                                timezone={event.timezone}
                                timezones={timezones}
                                calendars={calendars}
                                members={members}
                                errors={errors}
                            />
                            {canManage && (
                                <Button disabled={processing}>Save</Button>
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
                />
            </Page>
        </>
    );
}

CalendarEventShow.layout = {
    breadcrumbs: [{ title: 'Calendar', href: index() }],
};
