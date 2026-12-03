import { Head, Link, router } from '@inertiajs/react';
import { EmptyState, Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { show as showAsset } from '@/routes/assets';
import { show as showBill } from '@/routes/bills';
import { show as showEvent } from '@/routes/calendar/events';
import { show as showDocument } from '@/routes/documents';
import { destroy, index, read } from '@/routes/reminders';
import { show as showTask } from '@/routes/tasks';
import type { Reminder } from '@/types';

const href = (reminder: Reminder) => {
    switch (reminder.subject_type) {
        case 'task':
            return showTask(reminder.subject_id);
        case 'asset':
            return showAsset(reminder.subject_id);
        case 'document':
            return showDocument(reminder.subject_id);
        case 'bill':
            return showBill(reminder.subject_id);
        default:
            return showEvent(reminder.subject_id);
    }
};

function ReminderList({
    reminders,
    action,
}: {
    reminders: Reminder[];
    action: (reminder: Reminder) => React.ReactNode;
}) {
    return (
        <ul className="divide-y rounded-lg border">
            {reminders.map((reminder) => (
                <li
                    key={reminder.id}
                    className="flex items-center justify-between gap-3 p-3 text-sm"
                >
                    <Link
                        href={href(reminder)}
                        className={cn(
                            'min-w-0 flex-1 hover:underline',
                            reminder.read && 'text-muted-foreground',
                        )}
                    >
                        <span className="block truncate">{reminder.title}</span>
                        <span className="text-xs text-muted-foreground">
                            {reminder.scheduled_for.replace(' ', ' at ')}
                        </span>
                    </Link>
                    {action(reminder)}
                </li>
            ))}
        </ul>
    );
}

export default function RemindersIndex({
    delivered,
    upcoming,
    failed,
}: {
    delivered: Reminder[];
    upcoming: Reminder[];
    failed: Reminder[];
}) {
    return (
        <>
            <Head title="Reminders" />
            <Page
                title="Reminders"
                description="Set reminders from any task or event."
            >
                <Section title="Delivered">
                    {delivered.length === 0 ? (
                        <EmptyState>No reminders yet.</EmptyState>
                    ) : (
                        <ReminderList
                            reminders={delivered}
                            action={(reminder) =>
                                !reminder.read && (
                                    <Button
                                        size="sm"
                                        variant="ghost"
                                        onClick={() =>
                                            router.post(
                                                read.url(reminder.id),
                                                {},
                                                { preserveScroll: true },
                                            )
                                        }
                                    >
                                        Dismiss
                                    </Button>
                                )
                            }
                        />
                    )}
                </Section>
                {upcoming.length > 0 && (
                    <Section title="Upcoming">
                        <ReminderList
                            reminders={upcoming}
                            action={(reminder) =>
                                reminder.status === 'pending' && (
                                    <Button
                                        size="sm"
                                        variant="ghost"
                                        onClick={() =>
                                            router.delete(
                                                destroy.url(reminder.id),
                                                { preserveScroll: true },
                                            )
                                        }
                                    >
                                        Cancel
                                    </Button>
                                )
                            }
                        />
                    </Section>
                )}
                {failed.length > 0 && (
                    <Section title="Could not be delivered">
                        <ReminderList reminders={failed} action={() => null} />
                    </Section>
                )}
            </Page>
        </>
    );
}

RemindersIndex.layout = {
    breadcrumbs: [{ title: 'Reminders', href: index() }],
};
