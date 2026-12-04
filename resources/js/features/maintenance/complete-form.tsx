import { Form } from '@inertiajs/react';
import MaintenanceController from '@/actions/App/Domains/Household/Http/Controllers/MaintenanceController';
import { TextField } from '@/components/form-fields';
import { Button } from '@/components/ui/button';
import { DialogFooter } from '@/components/ui/dialog';
import type { MaintenanceItem } from '@/types';

export function CompleteMaintenanceForm({
    item,
    today,
    onDone,
}: {
    item: Pick<MaintenanceItem, 'id' | 'due_on' | 'provider'>;
    today: string;
    onDone?: () => void;
}) {
    return (
        <Form
            {...MaintenanceController.complete.form(item.id)}
            options={{ preserveScroll: true }}
            onSuccess={onDone}
            className="space-y-4"
        >
            {({ errors, processing }) => (
                <>
                    <div className="grid gap-3 sm:grid-cols-2">
                        {item.due_on && (
                            <input
                                type="hidden"
                                name="occurrence"
                                value={item.due_on}
                            />
                        )}
                        <TextField
                            label="Done on"
                            id={`done-${item.id}`}
                            name="completed_on"
                            type="date"
                            required
                            max={today}
                            defaultValue={today}
                            error={errors.completed_on}
                        />
                        <TextField
                            label="Cost"
                            id={`cost-${item.id}`}
                            name="cost"
                            inputMode="decimal"
                            placeholder="0.00"
                            error={errors.cost}
                        />
                        <TextField
                            label="Provider"
                            id={`provider-${item.id}`}
                            name="provider"
                            defaultValue={item.provider ?? ''}
                            error={errors.provider}
                        />
                        <TextField
                            label="Odometer (optional)"
                            id={`mileage-${item.id}`}
                            name="mileage"
                            type="number"
                            min={0}
                            error={errors.mileage}
                        />
                        <TextField
                            label="Notes"
                            id={`notes-${item.id}`}
                            name="notes"
                            error={errors.notes}
                            wrapperClassName="sm:col-span-2"
                        />
                    </div>
                    <DialogFooter>
                        <Button
                            disabled={processing}
                            data-test="log-maintenance-button"
                        >
                            Log it
                        </Button>
                    </DialogFooter>
                </>
            )}
        </Form>
    );
}
