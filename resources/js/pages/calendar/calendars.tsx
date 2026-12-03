import { Form, Head } from '@inertiajs/react';
import CalendarController from '@/actions/App/Domains/Calendar/Http/Controllers/CalendarController';
import { DeleteButton } from '@/components/delete-button';
import InputError from '@/components/input-error';
import { EmptyState, Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { CalendarFields } from '@/features/calendar/calendar-fields';
import {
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
            >
                {calendars.length === 0 && (
                    <EmptyState>No calendars yet.</EmptyState>
                )}

                {calendars.map((calendar) => (
                    <div
                        key={calendar.id}
                        className="space-y-2 rounded-lg border p-3"
                    >
                        <Form
                            {...CalendarController.update.form(calendar.id)}
                            options={{ preserveScroll: true }}
                        >
                            {({ errors, processing }) => (
                                <fieldset
                                    disabled={!canManage}
                                    className="space-y-3"
                                >
                                    <CalendarFields
                                        calendar={calendar}
                                        timezones={timezones}
                                        defaultTimezone={defaultTimezone}
                                        errors={errors}
                                    />
                                    {canManage && (
                                        <Button
                                            size="sm"
                                            variant="secondary"
                                            disabled={processing}
                                        >
                                            Save
                                        </Button>
                                    )}
                                </fieldset>
                            )}
                        </Form>
                        <div className="flex flex-wrap items-center gap-3 text-sm">
                            <a
                                href={exportMethod.url(calendar.id)}
                                className="underline"
                            >
                                Export .ics
                            </a>
                            {canManage && (
                                <Form
                                    action={importCalendar(calendar.id)}
                                    className="flex items-center gap-2"
                                >
                                    {({ errors, processing }) => (
                                        <>
                                            <label
                                                htmlFor={`import-${calendar.id}`}
                                                className="text-muted-foreground"
                                            >
                                                Import .ics
                                            </label>
                                            <input
                                                id={`import-${calendar.id}`}
                                                type="file"
                                                name="file"
                                                accept=".ics,text/calendar"
                                                required
                                                className="max-w-56 text-xs"
                                            />
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                disabled={processing}
                                            >
                                                Review
                                            </Button>
                                            <InputError message={errors.file} />
                                        </>
                                    )}
                                </Form>
                            )}
                        </div>
                        {calendar.events_count ? (
                            <p className="text-xs text-muted-foreground">
                                Events: {calendar.events_count}. Move or delete
                                them before deleting this calendar.
                            </p>
                        ) : (
                            canManage && (
                                <DeleteButton
                                    href={destroy(calendar.id)}
                                    title={`Delete ${calendar.name}?`}
                                    description="This calendar has no events."
                                />
                            )
                        )}
                    </div>
                ))}

                {canManage && (
                    <Section title="Add a calendar">
                        <Form
                            {...CalendarController.store.form()}
                            resetOnSuccess
                            options={{ preserveScroll: true }}
                            className="space-y-3"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <CalendarFields
                                        timezones={timezones}
                                        defaultTimezone={defaultTimezone}
                                        errors={errors}
                                    />
                                    <Button
                                        disabled={processing}
                                        data-test="add-calendar-button"
                                    >
                                        Add calendar
                                    </Button>
                                </>
                            )}
                        </Form>
                    </Section>
                )}

                <Subscriptions
                    subscriptions={subscriptions}
                    canManage={canManage}
                />
            </Page>
        </>
    );
}

Calendars.layout = {
    breadcrumbs: [
        { title: 'Calendar', href: index() },
        { title: 'Calendars', href: calendarSettings() },
    ],
};
