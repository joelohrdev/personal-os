import { Form, Head, Link, router } from '@inertiajs/react';
import { Gauge, Pencil, Upload } from 'lucide-react';
import AssetController from '@/actions/App/Domains/Household/Http/Controllers/AssetController';
import { FormDialog } from '@/components/form-dialog';
import { TextField } from '@/components/form-fields';
import { Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { DialogFooter } from '@/components/ui/dialog';
import { AssetFields } from '@/features/assets/asset-fields';
import { DocumentList } from '@/features/documents/document-list';
import { UploadDocumentForm } from '@/features/documents/upload-form';
import { formatDate, label } from '@/lib/format';
import { cn } from '@/lib/utils';
import { archive, index } from '@/routes/assets';
import {
    index as maintenanceIndex,
    show as showMaintenance,
} from '@/routes/maintenance';
import type {
    Asset,
    AssetType,
    DocumentCategory,
    StoredDocument,
} from '@/types';

type Props = {
    today: string;
    asset: Asset;
    maintenance: {
        id: number;
        title: string;
        due_on: string | null;
        due_mileage: number | null;
        mileage_interval: number | null;
        provider: string | null;
        is_due: boolean;
    }[];
    history: {
        id: number;
        maintenance_item_id: number;
        title: string;
        completed_on: string;
        cost: string | null;
        provider: string | null;
        mileage: number | null;
        notes: string | null;
    }[];
    mileage: {
        id: number;
        recorded_on: string;
        mileage: number;
        notes: string | null;
    }[];
    documents: StoredDocument[];
    assetTypes: AssetType[];
    documentCategories: DocumentCategory[];
    canManage: boolean;
};

const longDate = (date: string) =>
    formatDate(date, { month: 'short', day: 'numeric', year: 'numeric' });

function Fact({ name, value }: { name: string; value: string | null }) {
    if (!value) {
        return null;
    }

    return (
        <div>
            <dt className="text-xs text-muted-foreground">{name}</dt>
            <dd className="text-sm">{value}</dd>
        </div>
    );
}

export default function AssetShow({
    today,
    asset,
    maintenance,
    history,
    mileage,
    documents,
    assetTypes,
    documentCategories,
    canManage,
}: Props) {
    const isVehicle = asset.type === 'vehicle';
    const ended = (date: string | null | undefined) =>
        date ? `${longDate(date)}${date < today ? ' (ended)' : ''}` : null;

    return (
        <>
            <Head title={asset.name} />
            <Page
                title={asset.name}
                description={[
                    label(asset.type),
                    asset.archived_at ? 'Archived' : null,
                ]
                    .filter(Boolean)
                    .join(' · ')}
                actions={
                    canManage && (
                        <div className="flex gap-2">
                            <Button
                                variant="ghost"
                                size="sm"
                                onClick={() =>
                                    router.post(
                                        archive.url(asset.id),
                                        {},
                                        { preserveScroll: true },
                                    )
                                }
                            >
                                {asset.archived_at ? 'Restore' : 'Archive'}
                            </Button>
                            <EditAssetDialog
                                asset={asset}
                                assetTypes={assetTypes}
                            />
                        </div>
                    )
                }
            >
                <dl className="grid grid-cols-2 gap-3 surface p-4 sm:grid-cols-3">
                    <Fact
                        name="Make and model"
                        value={
                            [asset.brand, asset.model]
                                .filter(Boolean)
                                .join(' ') || null
                        }
                    />
                    <Fact
                        name="Serial number"
                        value={asset.serial_number ?? null}
                    />
                    <Fact name="Where" value={asset.location ?? null} />
                    <Fact
                        name="Bought"
                        value={
                            asset.purchased_on
                                ? `${longDate(asset.purchased_on)}${asset.purchase_price ? ` · ${asset.purchase_price}` : ''}`
                                : null
                        }
                    />
                    <Fact
                        name="Warranty"
                        value={
                            asset.warranty_expires_on
                                ? `${ended(asset.warranty_expires_on)}${asset.warranty_provider ? ` · ${asset.warranty_provider}` : ''}`
                                : null
                        }
                    />
                    <Fact name="Plate" value={asset.license_plate} />
                    <Fact name="VIN" value={asset.vin ?? null} />
                    <Fact
                        name="Registration"
                        value={ended(asset.registration_expires_on)}
                    />
                    <Fact
                        name="Insurance"
                        value={
                            asset.insurance_expires_on
                                ? `${ended(asset.insurance_expires_on)}${asset.insurance_provider ? ` · ${asset.insurance_provider}` : ''}`
                                : (asset.insurance_provider ?? null)
                        }
                    />
                    <Fact
                        name="Mileage"
                        value={
                            asset.current_mileage !== null
                                ? `${asset.current_mileage.toLocaleString()}${asset.mileage_recorded_on ? ` on ${longDate(asset.mileage_recorded_on)}` : ''}`
                                : null
                        }
                    />
                </dl>
                {asset.notes && (
                    <p className="text-sm whitespace-pre-line">{asset.notes}</p>
                )}

                <Section title="Maintenance">
                    {maintenance.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            Nothing scheduled.{' '}
                            <Link
                                href={maintenanceIndex()}
                                className="underline"
                            >
                                Schedule maintenance
                            </Link>
                        </p>
                    ) : (
                        <ul className="divide-y surface text-sm">
                            {maintenance.map((item) => (
                                <li key={item.id}>
                                    <Link
                                        href={showMaintenance(item.id)}
                                        className="flex justify-between gap-3 p-3 hover:bg-accent"
                                    >
                                        <span>{item.title}</span>
                                        <span
                                            className={cn(
                                                'shrink-0',
                                                item.is_due
                                                    ? 'text-destructive'
                                                    : 'text-muted-foreground',
                                            )}
                                        >
                                            {[
                                                item.due_on &&
                                                    longDate(item.due_on),
                                                item.due_mileage !== null &&
                                                    `${item.due_mileage.toLocaleString()} mi`,
                                            ]
                                                .filter(Boolean)
                                                .join(' or ') ||
                                                'Not scheduled'}
                                            {item.is_due && ' · due'}
                                        </span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </Section>

                <Section title="Service history">
                    {history.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No work logged yet.
                        </p>
                    ) : (
                        <ul className="divide-y surface text-sm">
                            {history.map((log) => (
                                <li
                                    key={log.id}
                                    className="flex flex-wrap justify-between gap-2 p-3"
                                >
                                    <span>
                                        {longDate(log.completed_on)} ·{' '}
                                        {log.title}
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

                {(isVehicle || mileage.length > 0) && (
                    <Section title="Mileage">
                        {mileage.length > 0 && (
                            <ul className="space-y-1 text-sm">
                                {mileage.map((reading) => (
                                    <li key={reading.id}>
                                        <span className="text-muted-foreground">
                                            {longDate(reading.recorded_on)}
                                        </span>{' '}
                                        {reading.mileage.toLocaleString()}
                                        {reading.notes && (
                                            <span className="text-muted-foreground">
                                                {' '}
                                                · {reading.notes}
                                            </span>
                                        )}
                                    </li>
                                ))}
                            </ul>
                        )}
                        {canManage && (
                            <div>
                                <RecordMileageDialog
                                    assetId={asset.id}
                                    today={today}
                                />
                            </div>
                        )}
                    </Section>
                )}

                <Section title="Receipts, warranties and files">
                    {documents.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No files yet.
                        </p>
                    ) : (
                        <DocumentList
                            documents={documents}
                            today={today}
                            showLinks={false}
                        />
                    )}
                    {canManage && (
                        <div>
                            <FormDialog
                                title="Upload a file"
                                description={`A receipt, warranty or other file for ${asset.name}.`}
                                trigger={
                                    <Button variant="outline" size="sm">
                                        <Upload aria-hidden />
                                        Upload a file
                                    </Button>
                                }
                            >
                                {(close) => (
                                    <UploadDocumentForm
                                        categories={documentCategories}
                                        fixedAssetId={asset.id}
                                        defaultCategory="receipt"
                                        onSuccess={close}
                                        inDialog
                                    />
                                )}
                            </FormDialog>
                        </div>
                    )}
                </Section>
            </Page>
        </>
    );
}

function RecordMileageDialog({
    assetId,
    today,
}: {
    assetId: number;
    today: string;
}) {
    return (
        <FormDialog
            title="Record mileage"
            trigger={
                <Button variant="outline" size="sm">
                    <Gauge aria-hidden />
                    Record mileage
                </Button>
            }
        >
            {(close) => (
                <Form
                    {...AssetController.storeMileage.form(assetId)}
                    resetOnSuccess={['mileage', 'notes']}
                    options={{ preserveScroll: true }}
                    onSuccess={close}
                    className="space-y-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-3 sm:grid-cols-2">
                                <TextField
                                    label="Odometer"
                                    name="mileage"
                                    type="number"
                                    min={0}
                                    required
                                    error={errors.mileage}
                                />
                                <TextField
                                    label="On"
                                    name="recorded_on"
                                    type="date"
                                    max={today}
                                    defaultValue={today}
                                    error={errors.recorded_on}
                                />
                                <TextField
                                    label="Note"
                                    name="notes"
                                    error={errors.notes}
                                    wrapperClassName="sm:col-span-2"
                                />
                            </div>
                            <DialogFooter>
                                <Button disabled={processing}>Record</Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            )}
        </FormDialog>
    );
}

function EditAssetDialog({
    asset,
    assetTypes,
}: {
    asset: Asset;
    assetTypes: AssetType[];
}) {
    return (
        <FormDialog
            title={`Edit ${asset.name}`}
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
                    key={asset.id}
                    {...AssetController.update.form(asset.id)}
                    options={{ preserveScroll: true }}
                    onSuccess={close}
                    className="space-y-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <AssetFields
                                asset={asset}
                                assetTypes={assetTypes}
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

AssetShow.layout = { breadcrumbs: [{ title: 'Assets', href: index() }] };
