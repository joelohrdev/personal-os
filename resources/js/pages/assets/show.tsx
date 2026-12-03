import { Form, Head, Link, router } from '@inertiajs/react';
import AssetController from '@/actions/App/Domains/Household/Http/Controllers/AssetController';
import { SelectField, TextField } from '@/components/form-fields';
import InputError from '@/components/input-error';
import { Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { AssetFields } from '@/features/assets/asset-fields';
import { formatDate, label, options } from '@/lib/format';
import { cn } from '@/lib/utils';
import { archive, index } from '@/routes/assets';
import {
    destroy as destroyDocument,
    show as showDocument,
} from '@/routes/assets/documents';
import {
    index as maintenanceIndex,
    show as showMaintenance,
} from '@/routes/maintenance';
import type { Asset, AssetDocument, AssetType } from '@/types';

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
    documents: AssetDocument[];
    assetTypes: AssetType[];
    documentKinds: string[];
    canManage: boolean;
};

const longDate = (date: string) =>
    formatDate(date, { month: 'short', day: 'numeric', year: 'numeric' });

const size = (bytes: number) =>
    bytes >= 1048576
        ? `${(bytes / 1048576).toFixed(1)} MB`
        : `${Math.max(1, Math.round(bytes / 1024))} KB`;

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
    documentKinds,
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
                        <Button
                            variant="ghost"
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
                    )
                }
            >
                <dl className="grid grid-cols-2 gap-3 rounded-lg border p-4 sm:grid-cols-3">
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
                        <ul className="divide-y rounded-lg border text-sm">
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
                        <ul className="divide-y rounded-lg border text-sm">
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
                        {canManage && (
                            <Form
                                {...AssetController.storeMileage.form(asset.id)}
                                resetOnSuccess={['mileage', 'notes']}
                                options={{ preserveScroll: true }}
                                className="flex flex-wrap items-end gap-3"
                            >
                                {({ errors, processing }) => (
                                    <>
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
                                        />
                                        <Button
                                            variant="outline"
                                            disabled={processing}
                                        >
                                            Record
                                        </Button>
                                    </>
                                )}
                            </Form>
                        )}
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
                    </Section>
                )}

                <Section title="Receipts, warranties and files">
                    {documents.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No files yet.
                        </p>
                    ) : (
                        <ul className="divide-y rounded-lg border text-sm">
                            {documents.map((document) => (
                                <li
                                    key={document.id}
                                    className="flex items-center justify-between gap-3 p-3"
                                >
                                    <a
                                        href={showDocument.url(document.id)}
                                        className="min-w-0 truncate underline-offset-4 hover:underline"
                                    >
                                        {document.original_name}
                                    </a>
                                    <span className="flex shrink-0 items-center gap-2 text-muted-foreground">
                                        {label(document.kind)} ·{' '}
                                        {size(document.size)}
                                        {canManage && (
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                onClick={() =>
                                                    router.delete(
                                                        destroyDocument.url(
                                                            document.id,
                                                        ),
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                            >
                                                Delete
                                            </Button>
                                        )}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                    {canManage && (
                        <Form
                            {...AssetController.storeDocument.form(asset.id)}
                            resetOnSuccess
                            options={{ preserveScroll: true }}
                            className="flex flex-wrap items-end gap-3"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <SelectField
                                        label="Kind"
                                        name="kind"
                                        defaultValue="receipt"
                                        options={options(documentKinds)}
                                        error={errors.kind}
                                    />
                                    <div className="grid gap-1.5">
                                        <input
                                            type="file"
                                            name="file"
                                            required
                                            aria-label="File"
                                            accept=".pdf,.jpg,.jpeg,.png,.webp,.heic"
                                            className="text-sm"
                                        />
                                        <InputError message={errors.file} />
                                    </div>
                                    <Button
                                        variant="outline"
                                        disabled={processing}
                                    >
                                        Upload
                                    </Button>
                                </>
                            )}
                        </Form>
                    )}
                    <p className="text-xs text-muted-foreground">
                        PDF or photo, up to 10 MB. Files are private to your
                        household.
                    </p>
                </Section>

                <Section title="Details">
                    <Form
                        key={asset.id}
                        {...AssetController.update.form(asset.id)}
                        options={{ preserveScroll: true }}
                    >
                        {({ errors, processing }) => (
                            <fieldset
                                disabled={!canManage}
                                className="space-y-3"
                            >
                                <AssetFields
                                    asset={asset}
                                    assetTypes={assetTypes}
                                    errors={errors}
                                />
                                {canManage && (
                                    <Button disabled={processing}>Save</Button>
                                )}
                            </fieldset>
                        )}
                    </Form>
                </Section>
            </Page>
        </>
    );
}

AssetShow.layout = { breadcrumbs: [{ title: 'Assets', href: index() }] };
