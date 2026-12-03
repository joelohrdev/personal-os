import { Form, Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import MaintenanceController from '@/actions/App/Domains/Household/Http/Controllers/MaintenanceController';
import { SelectField, TextField } from '@/components/form-fields';
import { EmptyState, Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { CompleteMaintenanceForm } from '@/features/maintenance/complete-form';
import { ScheduleFields } from '@/features/maintenance/schedule-fields';
import { formatDate, options } from '@/lib/format';
import { cn } from '@/lib/utils';
import { index, show } from '@/routes/maintenance';
import type { MaintenanceItem } from '@/types';

type Props = {
    today: string;
    items: MaintenanceItem[];
    assets: { id: number; name: string; type: string }[];
    assetTypes: string[];
    canManage: boolean;
};

function ItemRow({
    item,
    today,
    canManage,
}: {
    item: MaintenanceItem;
    today: string;
    canManage: boolean;
}) {
    const [logging, setLogging] = useState(false);

    return (
        <li className="space-y-3 p-3">
            <div className="flex items-center justify-between gap-3">
                <Link
                    href={show(item.id)}
                    className="min-w-0 flex-1 hover:underline"
                >
                    <span className="block truncate text-sm">{item.title}</span>
                    <span className="text-xs text-muted-foreground">
                        {item.asset?.name}
                    </span>
                </Link>
                <span
                    className={cn(
                        'shrink-0 text-sm',
                        item.due_on && item.due_on < today
                            ? 'text-destructive-foreground'
                            : 'text-muted-foreground',
                    )}
                >
                    {item.due_on
                        ? `Due ${formatDate(item.due_on, { month: 'short', day: 'numeric', year: 'numeric' })}`
                        : 'No longer scheduled'}
                </span>
                {canManage && item.due_on && !logging && (
                    <Button
                        size="sm"
                        variant="secondary"
                        onClick={() => setLogging(true)}
                    >
                        Mark done
                    </Button>
                )}
            </div>
            {logging && (
                <CompleteMaintenanceForm
                    item={item}
                    today={today}
                    onDone={() => setLogging(false)}
                />
            )}
        </li>
    );
}

export default function MaintenanceIndex({
    today,
    items,
    assets,
    assetTypes,
    canManage,
}: Props) {
    return (
        <>
            <Head title="Maintenance" />
            <Page
                title="Maintenance"
                description="Recurring upkeep for your home, vehicles and appliances."
            >
                {items.length === 0 ? (
                    <EmptyState>No maintenance scheduled yet.</EmptyState>
                ) : (
                    <ul className="divide-y rounded-lg border">
                        {items.map((item) => (
                            <ItemRow
                                key={item.id}
                                item={item}
                                today={today}
                                canManage={canManage}
                            />
                        ))}
                    </ul>
                )}

                {canManage && assets.length > 0 && (
                    <Section title="Schedule maintenance">
                        <Form
                            {...MaintenanceController.store.form()}
                            resetOnSuccess
                            options={{ preserveScroll: true }}
                            className="space-y-3"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <ScheduleFields
                                        assets={assets}
                                        errors={errors}
                                    />
                                    <Button
                                        disabled={processing}
                                        data-test="add-maintenance-button"
                                    >
                                        Add
                                    </Button>
                                </>
                            )}
                        </Form>
                    </Section>
                )}

                {canManage && (
                    <Section
                        title={
                            assets.length === 0
                                ? 'Start by adding something to look after'
                                : 'Add something to look after'
                        }
                    >
                        <Form
                            {...MaintenanceController.storeAsset.form()}
                            resetOnSuccess
                            options={{ preserveScroll: true }}
                            className="grid gap-3 sm:grid-cols-[1fr_12rem_auto] sm:items-end"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <TextField
                                        label="Name"
                                        id="asset-name"
                                        name="name"
                                        required
                                        placeholder="House, Honda Civic, Dishwasher…"
                                        error={errors.name}
                                    />
                                    <SelectField
                                        label="Type"
                                        id="asset-type"
                                        name="type"
                                        defaultValue="home"
                                        options={options(assetTypes)}
                                        error={errors.type}
                                    />
                                    <Button
                                        variant="secondary"
                                        disabled={processing}
                                        data-test="add-asset-button"
                                    >
                                        Add
                                    </Button>
                                </>
                            )}
                        </Form>
                    </Section>
                )}
            </Page>
        </>
    );
}

MaintenanceIndex.layout = {
    breadcrumbs: [{ title: 'Maintenance', href: index() }],
};
