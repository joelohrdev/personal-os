import {
    SelectField,
    TextareaField,
    TextField,
} from '@/components/form-fields';

export const frequencyOptions = [
    { value: 'DAILY', label: 'Days' },
    { value: 'WEEKLY', label: 'Weeks' },
    { value: 'MONTHLY', label: 'Months' },
    { value: 'YEARLY', label: 'Years' },
];

export function ScheduleFields({
    item,
    assets,
    errors,
}: {
    item?: {
        asset_id: number;
        title: string;
        repeat: string;
        repeat_interval: number;
        mode: string;
        due_on: string | null;
        provider: string | null;
        notes?: string | null;
    };
    assets: { id: number; name: string }[];
    errors: Record<string, string>;
}) {
    return (
        <div className="grid gap-3 sm:grid-cols-2">
            <TextField
                label="What needs doing"
                name="title"
                required
                maxLength={255}
                defaultValue={item?.title}
                placeholder="Replace furnace filter"
                error={errors.title}
            />
            <SelectField
                label="For"
                name="asset_id"
                defaultValue={item?.asset_id ?? assets[0]?.id}
                options={assets.map((asset) => ({
                    value: asset.id,
                    label: asset.name,
                }))}
                error={errors.asset_id}
            />
            <TextField
                label="Every"
                name="repeat_interval"
                type="number"
                min={1}
                max={99}
                required
                defaultValue={item?.repeat_interval ?? 3}
                error={errors.repeat_interval}
            />
            <SelectField
                label="Unit"
                name="repeat"
                defaultValue={item?.repeat ?? 'MONTHLY'}
                options={frequencyOptions}
                error={errors.repeat}
            />
            <SelectField
                label="Next date counts from"
                name="mode"
                defaultValue={item?.mode ?? 'after_completion'}
                options={[
                    {
                        value: 'after_completion',
                        label: 'When it was last done',
                    },
                    { value: 'fixed', label: 'A fixed schedule' },
                ]}
                error={errors.mode}
            />
            <TextField
                label="Next due"
                name="due_on"
                type="date"
                required
                defaultValue={item?.due_on ?? ''}
                error={errors.due_on}
            />
            <TextField
                label="Provider (optional)"
                name="provider"
                defaultValue={item?.provider ?? ''}
                error={errors.provider}
            />
            <TextareaField
                label="Notes"
                name="notes"
                defaultValue={item?.notes ?? ''}
                error={errors.notes}
                wrapperClassName="sm:col-span-2"
            />
        </div>
    );
}
