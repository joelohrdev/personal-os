import { Form, Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import MaintenanceController from '@/actions/App/Domains/Household/Http/Controllers/MaintenanceController';
import { FormDialog } from '@/components/form-dialog';
import { SelectField, TextField } from '@/components/form-fields';
import { EmptyState, Page } from '@/components/page';
import { Button } from '@/components/ui/button';
import { DialogFooter } from '@/components/ui/dialog';
import { CompleteMaintenanceForm } from '@/features/maintenance/complete-form';
import { ScheduleFields } from '@/features/maintenance/schedule-fields';
import { formatDate, options } from '@/lib/format';
import { cn } from '@/lib/utils';
import { index as assetsIndex } from '@/routes/assets';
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
    const mileage = item.asset?.current_mileage ?? null;
    const scheduled = item.due_on !== null || item.due_mileage != null;
    const mileageDue =
        item.due_mileage != null &&
        mileage !== null &&
        mileage >= item.due_mileage;
    const due = [
        item.due_on &&
            `Due ${formatDate(item.due_on, { month: 'short', day: 'numeric', year: 'numeric' })}`,
        item.due_mileage != null &&
            `${item.due_on ? 'or at' : 'Due at'} ${item.due_mileage.toLocaleString()} mi`,
    ]
        .filter(Boolean)
        .join(' ');

    return (
        <li className="p-3">
            <div className="flex items-center justify-between gap-3">
                <Link
                    href={show(item.id)}
                    className="min-w-0 flex-1 hover:underline"
                >
                    <span className="block truncate text-sm">{item.title}</span>
                    <span className="text-xs text-muted-foreground">
                        {item.asset?.name}
                        {mileage !== null &&
                            item.due_mileage != null &&
                            ` · now ${mileage.toLocaleString()} mi`}
                    </span>
                </Link>
                <span
                    className={cn(
                        'shrink-0 text-sm',
                        (item.due_on && item.due_on < today) || mileageDue
                            ? 'text-destructive'
                            : 'text-muted-foreground',
                    )}
                >
                    {due || 'No longer scheduled'}
                </span>
                {canManage && scheduled && (
                    <FormDialog
                        title={`Mark ${item.title} done`}
                        trigger={
                            <Button size="sm" variant="secondary">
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
                actions={
                    canManage && (
                        <div className="flex gap-2">
                            <AddAssetDialog
                                assetTypes={assetTypes}
                                primary={assets.length === 0}
                            />
                            {assets.length > 0 && (
                                <ScheduleMaintenanceDialog assets={assets} />
                            )}
                        </div>
                    )
                }
            >
                <p className="text-sm">
                    Details, warranties and files live under{' '}
                    <Link href={assetsIndex()} className="underline">
                        Assets
                    </Link>
                    .
                </p>
                {items.length === 0 ? (
                    <EmptyState>No maintenance scheduled yet.</EmptyState>
                ) : (
                    <ul className="divide-y surface">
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
            </Page>
        </>
    );
}

function ScheduleMaintenanceDialog({ assets }: { assets: Props['assets'] }) {
    return (
        <FormDialog
            title="Schedule maintenance"
            className="sm:max-w-2xl"
            trigger={
                <Button size="sm">
                    <Plus aria-hidden />
                    Schedule maintenance
                </Button>
            }
        >
            {(close) => (
                <Form
                    {...MaintenanceController.store.form()}
                    resetOnSuccess
                    options={{ preserveScroll: true }}
                    onSuccess={close}
                    className="space-y-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <ScheduleFields assets={assets} errors={errors} />
                            <DialogFooter>
                                <Button
                                    disabled={processing}
                                    data-test="add-maintenance-button"
                                >
                                    Add
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            )}
        </FormDialog>
    );
}

function AddAssetDialog({
    assetTypes,
    primary,
}: {
    assetTypes: string[];
    primary: boolean;
}) {
    return (
        <FormDialog
            title="Add something to look after"
            description="A home, vehicle or appliance to schedule upkeep for."
            trigger={
                <Button size="sm" variant={primary ? 'default' : 'outline'}>
                    <Plus aria-hidden />
                    Add an asset
                </Button>
            }
        >
            {(close) => (
                <Form
                    {...MaintenanceController.storeAsset.form()}
                    resetOnSuccess
                    options={{ preserveScroll: true }}
                    onSuccess={close}
                    className="space-y-4"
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
                            <DialogFooter>
                                <Button
                                    disabled={processing}
                                    data-test="add-asset-button"
                                >
                                    Add
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            )}
        </FormDialog>
    );
}

MaintenanceIndex.layout = {
    breadcrumbs: [{ title: 'Maintenance', href: index() }],
};
