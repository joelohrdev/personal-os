import { Form, Head } from '@inertiajs/react';
import { Pencil, Plus, Upload } from 'lucide-react';
import CalendarController from '@/actions/App/Domains/Calendar/Http/Controllers/CalendarController';
import { DeleteButton } from '@/components/delete-button';
import { FormDialog } from '@/components/form-dialog';
import InputError from '@/components/input-error';
import { EmptyState, Page } from '@/components/page';
import { Button } from '@/components/ui/button';
import { DialogFooter } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { CalendarFields } from '@/features/calendar/calendar-fields';
import {
    SubscribeDialog,
    Subscriptions,
    type Subscription,
} from '@/features/calendar/subscriptions';
import { index } from '@/routes/calendar';
import {
    destroy,
    exportMethod,
    index as calendarSettings,
} from '@/routes/calendars';
import { store as importCalendar } from '@/routes/calendars/import';
import type { CalendarSummary } from '@/types';

type Props = {
    calendars: CalendarSummary[];
    timezones: string[];
    defaultTimezone: string;
    subscriptions: Subscription[];
    canManage: boolean;
};

type TimezoneProps = {
    timezones: string[];
    defaultTimezone: string;
};

export default function Calendars({
    calendars,
    timezones,
    defaultTimezone,
    subscriptions,
    canManage,
}: Props) {
    return (
        <>
            <Head title="Calendars" />
            <Page
                title="Calendars"
                description="Color-code events, for example family, work or health."
                actions={
                    canManage && (
                        <div className="flex gap-2">
                            <SubscribeDialog />
                            <AddCalendarDialog
                                timezones={timezones}
                                defaultTimezone={defaultTimezone}
                            />
                        </div>
                    )
                }
            >
                {calendars.length === 0 ? (
                    <EmptyState>No calendars yet.</EmptyState>
                ) : (
                    <ul className="divide-y surface text-sm">
                        {calendars.map((calendar) => (
                            <CalendarRow
                                key={calendar.id}
                                calendar={calendar}
                                timezones={timezones}
                                defaultTimezone={defaultTimezone}
                                canManage={canManage}
                            />
                        ))}
                    </ul>
                )}

                <Subscriptions
                    subscriptions={subscriptions}
                    canManage={canManage}
                />
            </Page>
        </>
    );
}

function CalendarRow({
    calendar,
    timezones,
    defaultTimezone,
    canManage,
}: TimezoneProps & { calendar: CalendarSummary; canManage: boolean }) {
    return (
        <li className="flex flex-wrap items-center justify-between gap-3 p-3">
            <span className="min-w-0 space-y-0.5">
                <span className="flex items-center gap-2 font-medium">
                    <span
                        aria-hidden
                        className="size-3 shrink-0 rounded-full"
                        style={{ backgroundColor: calendar.color }}
                    />
                    <span className="break-words">{calendar.name}</span>
                </span>
                <span className="block text-xs text-muted-foreground">
                    {[calendar.timezone, `${calendar.events_count ?? 0} events`]
                        .filter(Boolean)
                        .join(' · ')}
                </span>
                {canManage && calendar.events_count ? (
                    <span className="block text-xs text-muted-foreground">
                        Move or delete its events before deleting this calendar.
                    </span>
                ) : null}
            </span>
            <span className="flex flex-wrap items-center gap-1">
                <Button asChild variant="ghost" size="sm">
                    <a href={exportMethod.url(calendar.id)}>Export .ics</a>
                </Button>
                {canManage && (
                    <>
                        <ImportCalendarDialog calendar={calendar} />
                        <EditCalendarDialog
                            calendar={calendar}
                            timezones={timezones}
                            defaultTimezone={defaultTimezone}
                        />
                        {!calendar.events_count && (
                            <DeleteButton
                                href={destroy(calendar.id)}
                                title={`Delete ${calendar.name}?`}
                                description="This calendar has no events."
                            />
                        )}
                    </>
                )}
            </span>
        </li>
    );
}

function AddCalendarDialog({ timezones, defaultTimezone }: TimezoneProps) {
    return (
        <FormDialog
            title="Add a calendar"
            className="sm:max-w-2xl"
            trigger={
                <Button size="sm" data-test="open-add-calendar">
                    <Plus aria-hidden />
                    Add a calendar
                </Button>
            }
        >
            {(close) => (
                <Form
                    {...CalendarController.store.form()}
                    resetOnSuccess
                    options={{ preserveScroll: true }}
                    onSuccess={close}
                    className="space-y-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <CalendarFields
                                timezones={timezones}
                                defaultTimezone={defaultTimezone}
                                errors={errors}
                            />
                            <DialogFooter>
                                <Button
                                    disabled={processing}
                                    data-test="add-calendar-button"
                                >
                                    Add calendar
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            )}
        </FormDialog>
    );
}

function EditCalendarDialog({
    calendar,
    timezones,
    defaultTimezone,
}: TimezoneProps & { calendar: CalendarSummary }) {
    return (
        <FormDialog
            title={`Edit ${calendar.name}`}
            className="sm:max-w-2xl"
            trigger={
                <Button variant="ghost" size="sm">
                    <Pencil aria-hidden />
                    Edit
                </Button>
            }
        >
            {(close) => (
                <Form
                    {...CalendarController.update.form(calendar.id)}
                    options={{ preserveScroll: true }}
                    onSuccess={close}
                    className="space-y-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <CalendarFields
                                calendar={calendar}
                                timezones={timezones}
                                defaultTimezone={defaultTimezone}
                                errors={errors}
                            />
                            <DialogFooter>
                                <Button disabled={processing}>Save</Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            )}
        </FormDialog>
    );
}

function ImportCalendarDialog({ calendar }: { calendar: CalendarSummary }) {
    const inputId = `import-${calendar.id}`;

    return (
        <FormDialog
            title={`Import into ${calendar.name}`}
            description="Choose an .ics file. You review its events before anything is added."
            trigger={
                <Button variant="ghost" size="sm">
                    <Upload aria-hidden />
                    Import .ics
                </Button>
            }
        >
            {(close) => (
                <Form
                    action={importCalendar(calendar.id)}
                    onSuccess={close}
                    className="space-y-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-1.5">
                                <Label htmlFor={inputId}>.ics file</Label>
                                <Input
                                    id={inputId}
                                    type="file"
                                    name="file"
                                    accept=".ics,text/calendar"
                                    required
                                    aria-invalid={
                                        errors.file ? true : undefined
                                    }
                                />
                                <InputError message={errors.file} />
                            </div>
                            <DialogFooter>
                                <Button disabled={processing}>Review</Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            )}
        </FormDialog>
    );
}

Calendars.layout = {
    breadcrumbs: [
        { title: 'Calendar', href: index() },
        { title: 'Calendars', href: calendarSettings() },
    ],
};
