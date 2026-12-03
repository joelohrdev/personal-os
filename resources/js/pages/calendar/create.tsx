import { Form, Head, Link } from '@inertiajs/react';
import CalendarEventController from '@/actions/App/Domains/Calendar/Http/Controllers/CalendarEventController';
import { EmptyState, Page } from '@/components/page';
import { Button } from '@/components/ui/button';
import { EventFields } from '@/features/calendar/event-fields';
import { index } from '@/routes/calendar';
import { index as calendarSettings } from '@/routes/calendars';
import type { CalendarSummary } from '@/types';

type Props = {
    date: string;
    timezone: string;
    timezones: string[];
    categories: string[];
    calendars: CalendarSummary[];
    members: { id: number; name: string }[];
};

export default function CalendarEventCreate(props: Props) {
    return (
        <>
            <Head title="New event" />
            <Page title="New event">
                {props.calendars.length === 0 ? (
                    <EmptyState>
                        Events live on a calendar.{' '}
                        <Link href={calendarSettings()} className="underline">
                            Add your first calendar
                        </Link>
                        .
                    </EmptyState>
                ) : (
                    <Form
                        {...CalendarEventController.store.form()}
                        className="space-y-4"
                    >
                        {({ errors, processing }) => (
                            <>
                                <EventFields {...props} errors={errors} />
                                <Button
                                    disabled={processing}
                                    data-test="save-event-button"
                                >
                                    Add event
                                </Button>
                            </>
                        )}
                    </Form>
                )}
            </Page>
        </>
    );
}

CalendarEventCreate.layout = {
    breadcrumbs: [{ title: 'Calendar', href: index() }],
};
