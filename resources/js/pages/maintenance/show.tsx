import { Form, Head } from '@inertiajs/react';
import MaintenanceController from '@/actions/App/Domains/Household/Http/Controllers/MaintenanceController';
import { DeleteButton } from '@/components/delete-button';
import { Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { CompleteMaintenanceForm } from '@/features/maintenance/complete-form';
import { ScheduleFields } from '@/features/maintenance/schedule-fields';
import { formatDate } from '@/lib/format';
import { destroy, index } from '@/routes/maintenance';
import type { MaintenanceLog } from '@/types';

type Props = {
    item: {
        id: number;
        asset_id: number;
        title: string;
        provider: string | null;
        notes: string | null;
        due_on: string | null;
        mode: string;
        repeat: string;
        repeat_interval: number;
        mileage_interval: number | null;
        due_mileage: number | null;
        asset: {
            id: number;
            name: string;
            type: string;
            current_mileage: number | null;
        };
    };
    logs: MaintenanceLog[];
    assets: { id: number; name: string }[];
    today: string;
    canManage: boolean;
};

export default function MaintenanceShow({
    item,
    logs,
    assets,
    today,
    canManage,
}: Props) {
    return (
        <>
            <Head title={item.title} />
            <Page
                title={item.title}
                description={
                    [
                        item.due_on &&
                            `Next due ${formatDate(item.due_on, { month: 'long', day: 'numeric', year: 'numeric' })}`,
                        item.due_mileage !== null &&
                            `${item.due_on ? 'or at' : 'Next due at'} ${item.due_mileage.toLocaleString()} mi${item.asset.current_mileage !== null ? ` (now ${item.asset.current_mileage.toLocaleString()})` : ''}`,
                    ]
                        .filter(Boolean)
                        .join(' ') || 'No longer scheduled'
                }
                actions={
                    canManage && (
                        <DeleteButton
                            href={destroy(item.id)}
                            title={`Delete ${item.title}?`}
                            description="The schedule and its history are removed."
                        />
                    )
                }
            >
                {canManage && (item.due_on || item.due_mileage !== null) && (
                    <Section title="Mark done">
                        <CompleteMaintenanceForm item={item} today={today} />
                    </Section>
                )}

                <Section title="Schedule">
                    <Form
                        key={item.due_on}
                        {...MaintenanceController.update.form(item.id)}
                        options={{ preserveScroll: true }}
                    >
                        {({ errors, processing }) => (
                            <fieldset
                                disabled={!canManage}
                                className="space-y-3"
                            >
                                <ScheduleFields
                                    item={item}
                                    assets={assets}
                                    errors={errors}
                                />
                                {canManage && (
                                    <Button
                                        variant="secondary"
                                        disabled={processing}
                                    >
                                        Save
                                    </Button>
                                )}
                            </fieldset>
                        )}
                    </Form>
                </Section>

                <Section title="History">
                    {logs.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            Not done yet.
                        </p>
                    ) : (
                        <ul className="divide-y rounded-lg border text-sm">
                            {logs.map((log) => (
                                <li
                                    key={log.id}
                                    className="flex flex-wrap justify-between gap-2 p-3"
                                >
                                    <span>
                                        {formatDate(log.completed_on, {
                                            month: 'short',
                                            day: 'numeric',
                                            year: 'numeric',
                                        })}
                                    </span>
                                    <span className="text-muted-foreground">
                                        {[
                                            log.mileage !== null &&
                                                `${log.mileage.toLocaleString()} mi`,
                                            log.cost && `Cost ${log.cost}`,
                                            log.provider,
                                            log.notes,
                                        ]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                </Section>
            </Page>
        </>
    );
}

MaintenanceShow.layout = {
    breadcrumbs: [{ title: 'Maintenance', href: index() }],
};
