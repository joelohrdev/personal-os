import {
    SelectField,
    TextareaField,
    TextField,
} from '@/components/form-fields';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { options } from '@/lib/format';
import type { DocumentCategory, StoredDocument } from '@/types';

export function DocumentFields({
    document,
    categories,
    assets,
    members,
    errors,
    fixedAssetId,
    fixedMemberId,
    defaultCategory = 'other',
}: {
    document?: StoredDocument;
    categories: DocumentCategory[];
    assets?: { id: number; name: string }[];
    members?: { id: number; name: string }[];
    errors: Record<string, string | undefined>;
    fixedAssetId?: number;
    fixedMemberId?: number;
    defaultCategory?: DocumentCategory;
}) {
    return (
        <div className="grid gap-3 sm:grid-cols-3">
            <TextField
                label="Title"
                name="title"
                placeholder="Taken from the file name if empty"
                defaultValue={document?.title ?? ''}
                error={errors.title}
                wrapperClassName="sm:col-span-2"
            />
            <SelectField
                label="Category"
                name="category"
                defaultValue={document?.category ?? defaultCategory}
                options={options(categories)}
                error={errors.category}
            />
            <TextField
                label="Expires"
                name="expires_on"
                type="date"
                defaultValue={document?.expires_on ?? ''}
                error={errors.expires_on}
            />
            {fixedMemberId !== undefined ? (
                <input
                    type="hidden"
                    name="family_member_id"
                    value={fixedMemberId}
                />
            ) : (
                members && (
                    <SelectField
                        label="Person"
                        name="family_member_id"
                        defaultValue={document?.family_member_id ?? ''}
                        placeholder="Nobody in particular"
                        options={members.map((member) => ({
                            value: member.id,
                            label: member.name,
                        }))}
                        error={errors.family_member_id}
                    />
                )
            )}
            {fixedAssetId !== undefined ? (
                <input type="hidden" name="asset_id" value={fixedAssetId} />
            ) : (
                assets && (
                    <SelectField
                        label="Asset"
                        name="asset_id"
                        defaultValue={document?.asset_id ?? ''}
                        placeholder="None"
                        options={assets.map((asset) => ({
                            value: asset.id,
                            label: asset.name,
                        }))}
                        error={errors.asset_id}
                    />
                )
            )}
            <TextareaField
                label="Notes"
                name="notes"
                defaultValue={document?.notes ?? ''}
                error={errors.notes}
                wrapperClassName="sm:col-span-3"
            />
            <div className="flex items-center gap-2 sm:col-span-3">
                <input type="hidden" name="is_private" value="0" />
                <Checkbox
                    id={`is-private-${document?.id ?? 'new'}`}
                    name="is_private"
                    value="1"
                    defaultChecked={document?.is_private ?? false}
                />
                <Label htmlFor={`is-private-${document?.id ?? 'new'}`}>
                    Private: only the household owner can see it
                </Label>
            </div>
        </div>
    );
}
