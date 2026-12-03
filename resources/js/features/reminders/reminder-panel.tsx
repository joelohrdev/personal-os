import { Form, router } from '@inertiajs/react';
import ReminderController from '@/actions/App/Domains/Reminders/Http/Controllers/ReminderController';
import InputError from '@/components/input-error';
import { Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { destroy } from '@/routes/reminders';
import type { Reminder } from '@/types';

export function ReminderPanel({
    subjectType,
    subjectId,
    reminders,
    presets = [],
}: {
    subjectType: Reminder['subject_type'];
    subjectId: number;
    reminders: Reminder[];
    presets?: { label: string; value: string }[];
}) {
    return (
        <Section title="Reminders">
            {reminders.length > 0 && (
                <ul className="divide-y rounded-lg border text-sm">
                    {reminders.map((reminder) => (
                        <li
                            key={reminder.id}
                            className="flex items-center justify-between gap-3 p-3"
                        >
                            <span>
                                {reminder.scheduled_for.replace(' ', ' at ')}
                                {reminder.status === 'sent' && (
                                    <span className="text-muted-foreground">
                                        {' '}
                                        · Sent
                                    </span>
                                )}
                            </span>
                            {reminder.status === 'pending' && (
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
                            )}
                        </li>
                    ))}
                </ul>
            )}
            <Form
                {...ReminderController.store.form()}
                resetOnSuccess
                options={{ preserveScroll: true }}
            >
                {({ errors, processing }) => (
                    <>
                        <div className="flex gap-2">
                            <input
                                type="hidden"
                                name="subject_type"
                                value={subjectType}
                            />
                            <input
                                type="hidden"
                                name="subject_id"
                                value={subjectId}
                            />
                            <Input
                                type="datetime-local"
                                name="remind_at"
                                required
                                aria-label="Remind me at"
                                className="w-auto"
                            />
                            <Button
                                variant="secondary"
                                disabled={processing}
                                data-test="add-reminder-button"
                            >
                                Remind me
                            </Button>
                        </div>
                        {presets.length > 0 && (
                            <div className="mt-2 flex flex-wrap gap-2">
                                {presets.map((preset) => (
                                    <Button
                                        key={preset.value}
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        disabled={processing}
                                        onClick={() =>
                                            router.post(
                                                ReminderController.store.url(),
                                                {
                                                    subject_type: subjectType,
                                                    subject_id: subjectId,
                                                    remind_at: preset.value,
                                                },
                                                { preserveScroll: true },
                                            )
                                        }
                                    >
                                        {preset.label}
                                    </Button>
                                ))}
                            </div>
                        )}
                        <InputError
                            message={errors.remind_at ?? errors.subject_id}
                        />
                    </>
                )}
            </Form>
        </Section>
    );
}
