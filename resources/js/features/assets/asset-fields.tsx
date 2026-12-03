import { useState } from 'react';
import {
    SelectField,
    TextareaField,
    TextField,
} from '@/components/form-fields';
import { options } from '@/lib/format';
import type { Asset, AssetType } from '@/types';

export function AssetFields({
    asset,
    assetTypes,
    errors,
}: {
    asset?: Asset;
    assetTypes: AssetType[];
    errors: Record<string, string | undefined>;
}) {
    const [type, setType] = useState<string>(asset?.type ?? 'home');

    return (
        <div className="grid gap-3 sm:grid-cols-3">
            <TextField
                label="Name"
                id="asset-name"
                name="name"
                required
                defaultValue={asset?.name ?? ''}
                error={errors.name}
                wrapperClassName="sm:col-span-2"
            />
            <SelectField
                label="Type"
                id="asset-type"
                name="type"
                value={type}
                onChange={(event) => setType(event.target.value)}
                options={options(assetTypes)}
                error={errors.type}
            />
            <TextField
                label="Brand"
                name="brand"
                defaultValue={asset?.brand ?? ''}
                error={errors.brand}
            />
            <TextField
                label="Model"
                name="model"
                defaultValue={asset?.model ?? ''}
                error={errors.model}
            />
            <TextField
                label="Serial number"
                name="serial_number"
                defaultValue={asset?.serial_number ?? ''}
                error={errors.serial_number}
            />
            <TextField
                label="Where it is"
                name="location"
                defaultValue={asset?.location ?? ''}
                error={errors.location}
            />
            <TextField
                label="Bought on"
                name="purchased_on"
                type="date"
                defaultValue={asset?.purchased_on ?? ''}
                error={errors.purchased_on}
            />
            <TextField
                label="Price"
                name="purchase_price"
                inputMode="decimal"
                placeholder="0.00"
                defaultValue={asset?.purchase_price ?? ''}
                error={errors.purchase_price}
            />
            <TextField
                label="Warranty ends"
                name="warranty_expires_on"
                type="date"
                defaultValue={asset?.warranty_expires_on ?? ''}
                error={errors.warranty_expires_on}
            />
            <TextField
                label="Warranty provider"
                name="warranty_provider"
                defaultValue={asset?.warranty_provider ?? ''}
                error={errors.warranty_provider}
                wrapperClassName="sm:col-span-2"
            />
            {type === 'vehicle' && (
                <>
                    <TextField
                        label="License plate"
                        name="license_plate"
                        defaultValue={asset?.license_plate ?? ''}
                        error={errors.license_plate}
                    />
                    <TextField
                        label="VIN"
                        name="vin"
                        defaultValue={asset?.vin ?? ''}
                        error={errors.vin}
                    />
                    <TextField
                        label="Registration ends"
                        name="registration_expires_on"
                        type="date"
                        defaultValue={asset?.registration_expires_on ?? ''}
                        error={errors.registration_expires_on}
                    />
                </>
            )}
            <TextField
                label="Insurance provider"
                name="insurance_provider"
                defaultValue={asset?.insurance_provider ?? ''}
                error={errors.insurance_provider}
                wrapperClassName="sm:col-span-2"
            />
            <TextField
                label="Insurance ends"
                name="insurance_expires_on"
                type="date"
                defaultValue={asset?.insurance_expires_on ?? ''}
                error={errors.insurance_expires_on}
            />
            <TextareaField
                label="Notes"
                name="notes"
                defaultValue={asset?.notes ?? ''}
                error={errors.notes}
                wrapperClassName="sm:col-span-3"
            />
        </div>
    );
}
