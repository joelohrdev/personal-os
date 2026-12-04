import { CalendarIcon } from 'lucide-react';
import { useState } from 'react';
import type { ComponentProps } from 'react';
import { Button } from '@/components/ui/button';
import { Calendar } from '@/components/ui/calendar';
import { Input } from '@/components/ui/input';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { useFieldValue } from '@/hooks/use-field-value';
import { cn } from '@/lib/utils';

export type DatePickerProps = {
    id?: string;
    name?: string;
    form?: string;
    value?: string;
    defaultValue?: string | null;
    onValueChange?: (value: string) => void;
    min?: string;
    max?: string;
    required?: boolean;
    disabled?: boolean;
    placeholder?: string;
    className?: string;
    'aria-invalid'?: boolean;
    'aria-label'?: string;
};

/** Read a Y-m-d string as a local date. */
export function parseDate(value: string | null | undefined): Date | undefined {
    const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(value ?? '');

    return match
        ? new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3]))
        : undefined;
}

/** Write a local date as a Y-m-d string. */
export function formatDate(date: Date): string {
    const pad = (part: number) => String(part).padStart(2, '0');

    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}

const thisYear = new Date().getFullYear();

/**
 * A shadcn date picker that submits its value as Y-m-d under `name`, like a native date input.
 */
export function DatePicker({
    id,
    name,
    form,
    value,
    defaultValue,
    onValueChange,
    min,
    max,
    required,
    disabled,
    placeholder = 'Pick a date',
    className,
    'aria-invalid': invalid,
    'aria-label': ariaLabel,
}: DatePickerProps) {
    const [open, setOpen] = useState(false);
    const field = useFieldValue(value, defaultValue ?? '', onValueChange);
    const selected = parseDate(field.value);
    const before = parseDate(min);
    const after = parseDate(max);

    return (
        <>
            <Popover open={open} onOpenChange={setOpen}>
                <PopoverTrigger asChild>
                    <Button
                        id={id}
                        type="button"
                        variant="outline"
                        disabled={disabled}
                        aria-invalid={invalid}
                        aria-label={ariaLabel}
                        className={cn(
                            'w-full justify-between rounded-md px-3 font-normal',
                            !selected && 'text-muted-foreground',
                            className,
                        )}
                    >
                        {selected
                            ? selected.toLocaleDateString(undefined, {
                                  weekday: 'short',
                                  month: 'short',
                                  day: 'numeric',
                                  year: 'numeric',
                              })
                            : placeholder}
                        <CalendarIcon className="text-muted-foreground" />
                    </Button>
                </PopoverTrigger>
                <PopoverContent className="w-auto p-0" align="start">
                    <Calendar
                        mode="single"
                        selected={selected}
                        defaultMonth={selected}
                        captionLayout="dropdown"
                        startMonth={new Date(1900, 0)}
                        endMonth={new Date(thisYear + 20, 11)}
                        disabled={[
                            ...(before ? [{ before }] : []),
                            ...(after ? [{ after }] : []),
                        ]}
                        onSelect={(date) => {
                            field.setValue(date ? formatDate(date) : '');
                            setOpen(false);
                        }}
                    />
                    {!required && selected && (
                        <div className="border-t p-2">
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                className="w-full"
                                onClick={() => {
                                    field.setValue('');
                                    setOpen(false);
                                }}
                            >
                                Clear date
                            </Button>
                        </div>
                    )}
                </PopoverContent>
            </Popover>
            <input
                ref={field.inputRef}
                type="hidden"
                name={name}
                form={form}
                value={field.value}
            />
        </>
    );
}

/**
 * A date picker beside a time input that submits "Y-m-dTH:i" under `name`, like a native
 * datetime-local input.
 */
export function DateTimePicker({
    id,
    name,
    form,
    value,
    defaultValue,
    onValueChange,
    min,
    required,
    disabled,
    className,
    'aria-invalid': invalid,
    'aria-label': ariaLabel,
}: DatePickerProps) {
    const field = useFieldValue(value, defaultValue ?? '', onValueChange);
    const [datePart = '', timePart = ''] = field.value.split('T');

    const change = (date: string, time: string) =>
        field.setValue(date ? `${date}T${time || '09:00'}` : '');

    return (
        <div className={cn('flex gap-2', className)}>
            <DatePicker
                id={id}
                value={datePart}
                onValueChange={(date) => change(date, timePart)}
                min={min?.slice(0, 10)}
                required={required}
                aria-label={ariaLabel ? `${ariaLabel} (date)` : undefined}
                disabled={disabled}
                aria-invalid={invalid}
            />
            <TimeInput
                aria-label="Time"
                value={timePart.slice(0, 5)}
                onChange={(event) => change(datePart, event.target.value)}
                disabled={disabled || !datePart}
                aria-invalid={invalid}
                className="w-32 shrink-0"
            />
            <input
                ref={field.inputRef}
                type="hidden"
                name={name}
                form={form}
                value={field.value}
            />
        </div>
    );
}

/** The shadcn time input: a plain Input without the browser's picker icon. */
export function TimeInput({
    className,
    ...props
}: Omit<ComponentProps<typeof Input>, 'type'>) {
    return (
        <Input
            type="time"
            className={cn(
                'appearance-none bg-card [&::-webkit-calendar-picker-indicator]:hidden [&::-webkit-calendar-picker-indicator]:appearance-none',
                className,
            )}
            {...props}
        />
    );
}
