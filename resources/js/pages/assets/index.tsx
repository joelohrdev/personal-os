import { Form, Head, Link, router } from '@inertiajs/react';
import MaintenanceController from '@/actions/App/Domains/Household/Http/Controllers/MaintenanceController';
import { EmptyState, Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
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
                            <ul className="divide-y rounded-lg border">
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
                                                    asset.documents_count &&
                                                        `${asset.documents_count} files`,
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

                <div className="flex items-center gap-2">
                    <Checkbox
                        id="show-archived"
                        checked={showArchived}
                        onCheckedChange={(on) =>
                            router.get(
                                index.url({
                                    query: { archived: on ? 1 : undefined },
                                }),
                                {},
                                { preserveScroll: true },
                            )
                        }
                    />
                    <Label htmlFor="show-archived">Show archived</Label>
                </div>

                {canManage && (
                    <Section title="Add an asset">
                        <Form
                            {...MaintenanceController.storeAsset.form()}
                            resetOnSuccess
                            options={{ preserveScroll: true }}
                            className="space-y-3"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <AssetFields
                                        assetTypes={assetTypes}
                                        errors={errors}
                                    />
                                    <Button disabled={processing}>Add</Button>
                                </>
                            )}
                        </Form>
                    </Section>
                )}
            </Page>
        </>
    );
}

AssetsIndex.layout = { breadcrumbs: [{ title: 'Assets', href: index() }] };
