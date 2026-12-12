import { Form, router } from '@inertiajs/react';
import { Plus, UtensilsCrossed } from 'lucide-react';
import type { CSSProperties } from 'react';
import DinnerController from '@/actions/App/Domains/Calendar/Http/Controllers/DinnerController';
import { FormDialog } from '@/components/form-dialog';
import { TextareaField, TextField } from '@/components/form-fields';
import { Button } from '@/components/ui/button';
import { DialogFooter } from '@/components/ui/dialog';
import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import { destroy } from '@/routes/calendar/dinners';

export type Dinner = { title: string; notes: string | null };

/** Planned dinners in view, keyed by YYYY-MM-DD. */
export type Dinners = Record<string, Dinner>;

/**
 * The day's dinner, or an "Add dinner" prompt when nothing is planned. Opens the dinner
 * dialog for that day.
 */
export function DinnerSlot({
    day,
    dinner,
    onEdit,
    className,
    style,
}: {
    day: string;
    dinner: Dinner | undefined;
    onEdit: (day: string) => void;
    className?: string;
    style?: CSSProperties;
}) {
    return (
        <button
            type="button"
            onClick={() => onEdit(day)}
            style={style}
            title={dinner?.notes ?? undefined}
            aria-label={
                dinner
                    ? `Dinner on ${formatDate(day, { weekday: 'long' })}: ${dinner.title}. Edit`
                    : `Add dinner for ${formatDate(day, { weekday: 'long', month: 'short', day: 'numeric' })}`
            }
            className={cn(
                'flex min-w-0 items-center gap-1.5 rounded-md text-left text-xs hover:bg-accent',
                dinner ? 'text-foreground' : 'text-muted-foreground',
                className,
            )}
        >
            {dinner ? (
                <UtensilsCrossed
                    aria-hidden
                    className="size-3.5 shrink-0 text-brand"
                />
            ) : (
                <Plus aria-hidden className="size-3.5 shrink-0" />
            )}
            <span className="truncate">{dinner ? dinner.title : 'Dinner'}</span>
        </button>
    );
}

/** Set, change or clear what's for dinner on one day. */
export function DinnerDialog({
    day,
    dinner,
    onClose,
}: {
    day: string | null;
    dinner: Dinner | undefined;
    onClose: () => void;
}) {
    return (
        <FormDialog
            title={
                day
                    ? `Dinner on ${formatDate(day, { weekday: 'long', month: 'short', day: 'numeric' })}`
                    : 'Dinner'
            }
            open={day !== null}
            onOpenChange={(open) => !open && onClose()}
        >
            {(close) =>
                day && (
                    <Form
                        key={day}
                        {...DinnerController.update.form(day)}
                        options={{ preserveScroll: true }}
                        onSuccess={close}
                        className="space-y-4"
                    >
                        {({ errors, processing }) => (
                            <>
                                <TextField
                                    label="What's for dinner"
                                    name="title"
                                    required
                                    autoFocus
                                    maxLength={255}
                                    defaultValue={dinner?.title ?? ''}
                                    error={errors.title}
                                />
                                <TextareaField
                                    label="Notes"
                                    name="notes"
                                    maxLength={500}
                                    rows={2}
                                    placeholder="Recipe link, who's cooking, what to thaw…"
                                    defaultValue={dinner?.notes ?? ''}
                                    error={errors.notes}
                                />
                                <DialogFooter className="gap-2 sm:justify-between">
                                    {dinner ? (
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            disabled={processing}
                                            onClick={() =>
                                                router.delete(
                                                    destroy.url(day),
                                                    {
                                                        preserveScroll: true,
                                                        onSuccess: close,
                                                    },
                                                )
                                            }
                                        >
                                            Remove
                                        </Button>
                                    ) : (
                                        <span />
                                    )}
                                    <Button disabled={processing}>Save</Button>
                                </DialogFooter>
                            </>
                        )}
                    </Form>
                )
            }
        </FormDialog>
    );
}
