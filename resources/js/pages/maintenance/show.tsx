import { Form, Head } from '@inertiajs/react';
import { Check, Pencil } from 'lucide-react';
import MaintenanceController from '@/actions/App/Domains/Household/Http/Controllers/MaintenanceController';
import { DeleteButton } from '@/components/delete-button';
import { FormDialog } from '@/components/form-dialog';
import { Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { DialogFooter } from '@/components/ui/dialog';
import { CompleteMaintenanceForm } from '@/features/maintenance/complete-form';
import {
    frequencyOptions,
    ScheduleFields,
} from '@/features/maintenance/schedule-fields';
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
                        <div className="flex gap-2">
                            <DeleteButton
                                href={destroy(item.id)}
                                title={`Delete ${item.title}?`}
                                description="The schedule and its history are removed."
                            />
                            <EditScheduleDialog item={item} assets={assets} />
                            {(item.due_on || item.due_mileage !== null) && (
                                <FormDialog
                                    title={`Mark ${item.title} done`}
                                    trigger={
                                        <Button size="sm">
                                            <Check aria-hidden />
                                            Mark done
                                        </Button>
                                    }
                                >
                                    {(close) => (
                                        <CompleteMaintenanceForm
                                            item={item}
                                            today={today}
                                            onDone={close}
                                        />
                                    )}
                                </FormDialog>
                            )}
                        </div>
                    )
                }
            >
                <div className="space-y-1 text-sm">
                    <p className="text-muted-foreground">
                        {[
                            item.asset.name,
                            item.repeat &&
                                `Every ${item.repeat_interval} ${(
                                    frequencyOptions.find(
                                        (option) =>
                                            option.value === item.repeat,
                                    )?.label ?? item.repeat
                                ).toLowerCase()}`,
                            item.mileage_interval !== null &&
                                `every ${item.mileage_interval.toLocaleString()} mi`,
                            item.provider,
                        ]
                            .filter(Boolean)
                            .join(' · ')}
                    </p>
                    {item.notes && (
                        <p className="whitespace-pre-line">{item.notes}</p>
                    )}
                </div>

                <Section title="History">
                    {logs.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            Not done yet.
                        </p>
                    ) : (
                        <ul className="divide-y surface text-sm">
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

function EditScheduleDialog({
    item,
    assets,
}: {
    item: Props['item'];
    assets: Props['assets'];
}) {
    return (
        <FormDialog
            title={`Edit ${item.title}`}
            className="sm:max-w-2xl"
            trigger={
                <Button variant="outline" size="sm">
                    <Pencil aria-hidden />
                    Edit
                </Button>
            }
        >
            {(close) => (
                <Form
                    key={item.due_on}
                    {...MaintenanceController.update.form(item.id)}
                    options={{ preserveScroll: true }}
                    onSuccess={close}
                    className="space-y-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <ScheduleFields
                                item={item}
                                assets={assets}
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

MaintenanceShow.layout = {
    breadcrumbs: [{ title: 'Maintenance', href: index() }],
};
