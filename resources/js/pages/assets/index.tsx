import { Form, Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import MaintenanceController from '@/actions/App/Domains/Household/Http/Controllers/MaintenanceController';
import { FormDialog } from '@/components/form-dialog';
import { EmptyState, Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { DialogFooter } from '@/components/ui/dialog';
import { AssetFields } from '@/features/assets/asset-fields';
import { RenewalList } from '@/features/assets/renewal-list';
import { label } from '@/lib/format';
import { index, show } from '@/routes/assets';
import type { Asset, AssetType, Renewal } from '@/types';

type Props = {
    today: string;
    showArchived: boolean;
    assets: Asset[];
    renewals: Renewal[];
    assetTypes: AssetType[];
    canManage: boolean;
};

export default function AssetsIndex({
    showArchived,
    assets,
    renewals,
    assetTypes,
    canManage,
}: Props) {
    const groups = assetTypes
        .map((type) => ({
            type,
            assets: assets.filter((asset) => asset.type === type),
        }))
        .filter((group) => group.assets.length > 0);

    return (
        <>
            <Head title="Assets" />
            <Page
                title="Assets"
                description="Vehicles, appliances, electronics and the home: details, warranties, receipts and service history."
                actions={
                    <div className="flex gap-2">
                        <Button asChild variant="ghost" size="sm">
                            <Link
                                href={index.url({
                                    query: {
                                        archived: showArchived ? undefined : 1,
                                    },
                                })}
                                preserveScroll
                                aria-pressed={showArchived}
                            >
                                {showArchived
                                    ? 'Hide archived'
                                    : 'Show archived'}
                            </Link>
                        </Button>
                        {canManage && (
                            <FormDialog
                                title="Add an asset"
                                className="sm:max-w-2xl"
                                trigger={
                                    <Button size="sm">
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
                                                <AssetFields
                                                    assetTypes={assetTypes}
                                                    errors={errors}
                                                />
                                                <DialogFooter>
                                                    <Button
                                                        disabled={processing}
                                                    >
                                                        Add
                                                    </Button>
                                                </DialogFooter>
                                            </>
                                        )}
                                    </Form>
                                )}
                            </FormDialog>
                        )}
                    </div>
                }
            >
                {renewals.length > 0 && (
                    <Section title="Renewals">
                        <RenewalList renewals={renewals} />
                    </Section>
                )}

                {groups.length === 0 ? (
                    <EmptyState>Nothing added yet.</EmptyState>
                ) : (
                    groups.map((group) => (
                        <Section key={group.type} title={label(group.type)}>
                            <ul className="divide-y surface">
                                {group.assets.map((asset) => (
                                    <li key={asset.id}>
                                        <Link
                                            href={show(asset.id)}
                                            className="flex flex-wrap justify-between gap-2 p-3 text-sm hover:bg-accent"
                                        >
                                            <span>
                                                <span className="font-medium">
                                                    {asset.name}
                                                </span>
                                                {(asset.brand ||
                                                    asset.model) && (
                                                    <span className="text-muted-foreground">
                                                        {' '}
                                                        ·{' '}
                                                        {[
                                                            asset.brand,
                                                            asset.model,
                                                        ]
                                                            .filter(Boolean)
                                                            .join(' ')}
                                                    </span>
                                                )}
                                                {asset.archived_at && (
                                                    <span className="text-muted-foreground">
                                                        {' '}
                                                        · archived
                                                    </span>
                                                )}
                                            </span>
                                            <span className="text-muted-foreground">
                                                {[
                                                    asset.current_mileage !==
                                                        null &&
                                                        `${asset.current_mileage.toLocaleString()} mi`,
                                                    asset.maintenance_items_count &&
                                                        `${asset.maintenance_items_count} maintenance`,
                                                ]
                                                    .filter(Boolean)
                                                    .join(' · ')}
                                            </span>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </Section>
                    ))
                )}
            </Page>
        </>
    );
}

AssetsIndex.layout = { breadcrumbs: [{ title: 'Assets', href: index() }] };
