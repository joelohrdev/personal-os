import { Form, router } from '@inertiajs/react';
import CalendarSubscriptionController from '@/actions/App/Domains/Calendar/Http/Controllers/CalendarSubscriptionController';
import { DeleteButton } from '@/components/delete-button';
import { TextField } from '@/components/form-fields';
import { EmptyState, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { destroy, sync } from '@/routes/calendar-subscriptions';

export type Subscription = {
    id: number;
    host: string;
    calendar: { id: number; name: string; color: string };
    events_count: number;
    last_synced_at: string | null;
    last_error: string | null;
    paused: boolean;
};

/**
 * Read-only calendar feeds (Google, iCloud, Outlook, school or team calendars) that sync hourly.
 */
export function Subscriptions({
    subscriptions,
    canManage,
}: {
    subscriptions: Subscription[];
    canManage: boolean;
}) {
    return (
        <Section title="Subscribed calendars">
            <p className="text-sm text-muted-foreground">
                Paste a calendar's public or secret iCal address. It syncs every
                hour, one way: changes are made at the source, never here.
            </p>
            {subscriptions.length === 0 ? (
                <EmptyState>No subscriptions.</EmptyState>
            ) : (
                <ul className="divide-y rounded-lg border text-sm">
                    {subscriptions.map((subscription) => (
                        <li
                            key={subscription.id}
                            className="flex flex-wrap items-center justify-between gap-3 p-3"
                        >
                            <span className="space-y-0.5">
                                <span className="flex items-center gap-2 font-medium">
                                    <span
                                        aria-hidden
                                        className="size-3 rounded-full"
                                        style={{
                                            backgroundColor:
                                                subscription.calendar.color,
                                        }}
                                    />
                                    {subscription.calendar.name}
                                </span>
                                <span className="block text-xs text-muted-foreground">
                                    {subscription.host} ·{' '}
                                    {subscription.events_count} events ·{' '}
                                    {subscription.last_synced_at
                                        ? `synced ${new Date(subscription.last_synced_at).toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' })}`
                                        : 'not synced yet'}
                                    {subscription.paused && ' · paused'}
                                </span>
                                {subscription.last_error && (
                                    <span className="block text-xs text-destructive-foreground">
                                        {subscription.last_error}
                                    </span>
                                )}
                            </span>
                            {canManage && (
                                <span className="flex gap-2">
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() =>
                                            router.post(
                                                sync.url(subscription.id),
                                                {},
                                                { preserveScroll: true },
                                            )
                                        }
                                    >
                                        Sync now
                                    </Button>
                                    <DeleteButton
                                        href={destroy(subscription.id)}
                                        title={`Unsubscribe from ${subscription.calendar.name}?`}
                                        description="Its calendar and synced events are removed here. Nothing changes at the source."
                                    />
                                </span>
                            )}
                        </li>
                    ))}
                </ul>
            )}
            {canManage && (
                <Form
                    {...CalendarSubscriptionController.store.form()}
                    resetOnSuccess
                    options={{ preserveScroll: true }}
                    className="grid gap-3 sm:grid-cols-[1fr_auto]"
                >
                    {({ errors, processing }) => (
                        <>
                            <TextField
                                label="Calendar address"
                                id="subscription-url"
                                name="url"
                                type="url"
                                required
                                placeholder="webcal://… or https://….ics"
                                error={errors.url}
                                wrapperClassName="sm:col-span-2"
                            />
                            <TextField
                                label="Name"
                                id="subscription-name"
                                name="name"
                                required
                                maxLength={255}
                                error={errors.name}
                            />
                            <TextField
                                label="Color"
                                id="subscription-color"
                                name="color"
                                type="color"
                                className="h-9 w-20 p-1"
                                defaultValue="#16a34a"
                                error={errors.color}
                            />
                            <Button
                                disabled={processing}
                                className="sm:col-span-2 sm:justify-self-start"
                            >
                                {processing ? 'Subscribing…' : 'Subscribe'}
                            </Button>
                        </>
                    )}
                </Form>
            )}
        </Section>
    );
}
