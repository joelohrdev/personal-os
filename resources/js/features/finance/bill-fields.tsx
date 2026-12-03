import {
    SelectField,
    TextareaField,
    TextField,
} from '@/components/form-fields';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { frequencyOptions } from '@/features/maintenance/schedule-fields';
import { options } from '@/lib/format';
import type { Bill, BillKind } from '@/types';

export function BillFields({
    bill,
    billKinds,
    defaultCurrency,
    errors,
}: {
    bill?: Bill;
    billKinds: BillKind[];
    defaultCurrency?: string;
    errors: Record<string, string>;
}) {
    const id = bill?.id ?? 'new';

    return (
        <div className="grid gap-3 sm:grid-cols-3">
            <TextField
                label="Name"
                name="name"
                required
                maxLength={255}
                defaultValue={bill?.name}
                placeholder="Electricity"
                error={errors.name}
            />
            <SelectField
                label="Kind"
                name="kind"
                defaultValue={bill?.kind ?? 'bill'}
                options={options(billKinds)}
                error={errors.kind}
            />
            <TextField
                label="Payee (optional)"
                name="payee"
                maxLength={255}
                defaultValue={bill?.payee ?? ''}
                error={errors.payee}
            />
            <TextField
                label="Amount"
                name="amount"
                inputMode="decimal"
                required
                defaultValue={bill?.amount}
                placeholder="0.00"
                error={errors.amount}
            />
            <TextField
                label="Currency"
                name="currency"
                required
                maxLength={3}
                defaultValue={bill?.currency ?? defaultCurrency ?? 'USD'}
                error={errors.currency}
            />
            <TextField
                label="Next due"
                name="next_due_on"
                type="date"
                defaultValue={bill?.next_due_on ?? ''}
                error={errors.next_due_on}
            />
            <TextField
                label="Repeats every"
                name="repeat_interval"
                type="number"
                min={1}
                max={99}
                defaultValue={bill?.repeat_interval ?? 1}
                error={errors.repeat_interval}
            />
            <SelectField
                label="Unit"
                name="repeat"
                defaultValue={bill ? (bill.repeat ?? '') : 'MONTHLY'}
                options={[
                    { value: '', label: 'Does not repeat' },
                    ...frequencyOptions,
                ]}
                error={errors.repeat}
            />
            <TextField
                label="Remind days before"
                name="remind_days_before"
                type="number"
                min={0}
                max={60}
                defaultValue={bill?.remind_days_before ?? 3}
                error={errors.remind_days_before}
            />
            <TextareaField
                label="Notes"
                name="notes"
                defaultValue={bill?.notes ?? ''}
                error={errors.notes}
                wrapperClassName="sm:col-span-3"
            />
            <div className="flex items-center gap-2 sm:col-span-3">
                <input type="hidden" name="autopay" value="0" />
                <Checkbox
                    id={`autopay-${id}`}
                    name="autopay"
                    value="1"
                    defaultChecked={bill?.autopay ?? false}
                />
                <Label htmlFor={`autopay-${id}`}>
                    Paid automatically by the provider
                </Label>
            </div>
            <p className="text-xs text-muted-foreground sm:col-span-3">
                Tracking only. Never enter card or bank numbers here.
            </p>
        </div>
    );
}
