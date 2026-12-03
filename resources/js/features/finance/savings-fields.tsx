import { TextareaField, TextField } from '@/components/form-fields';
import type { SavingsGoal } from '@/types';

export function SavingsFields({
    goal,
    defaultCurrency,
    errors,
}: {
    goal?: SavingsGoal;
    defaultCurrency?: string;
    errors: Record<string, string>;
}) {
    return (
        <div className="grid gap-3 sm:grid-cols-4">
            <TextField
                label="Saving for"
                name="name"
                required
                maxLength={255}
                defaultValue={goal?.name}
                placeholder="Emergency fund"
                error={errors.name}
            />
            <TextField
                label="Target"
                name="target_amount"
                inputMode="decimal"
                required
                defaultValue={goal?.target_amount}
                placeholder="0.00"
                error={errors.target_amount}
            />
            <TextField
                label="Currency"
                name="currency"
                required
                maxLength={3}
                defaultValue={goal?.currency ?? defaultCurrency ?? 'USD'}
                error={errors.currency}
            />
            <TextField
                label="By (optional)"
                name="target_on"
                type="date"
                defaultValue={goal?.target_on ?? ''}
                error={errors.target_on}
            />
            <TextareaField
                label="Notes"
                name="notes"
                defaultValue={goal?.notes ?? ''}
                error={errors.notes}
                wrapperClassName="sm:col-span-4"
            />
        </div>
    );
}

export function SavingsProgress({ goal }: { goal: SavingsGoal }) {
    return (
        <div
            className="h-2 overflow-hidden rounded-full bg-muted"
            role="progressbar"
            aria-valuemin={0}
            aria-valuemax={100}
            aria-valuenow={goal.percent ?? 0}
        >
            <div
                className="h-full rounded-full bg-primary"
                style={{ width: `${goal.percent ?? 0}%` }}
            />
        </div>
    );
}
