import type { ChangeEvent, ComponentProps, PropsWithChildren } from 'react';
import {
    DatePicker,
    DateTimePicker,
    TimeInput,
} from '@/components/date-picker';
import InputError from '@/components/input-error';
import { SelectControl } from '@/components/select-control';
import type { SelectControlProps } from '@/components/select-control';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { cn } from '@/lib/utils';

export function Field({
    id,
    label,
    error,
    className,
    children,
}: PropsWithChildren<{
    id: string;
    label: string;
    error?: string;
    className?: string;
}>) {
    return (
        <div className={cn('grid content-start gap-1.5', className)}>
            <Label htmlFor={id}>{label}</Label>
            {children}
            <InputError message={error} />
        </div>
    );
}

type FieldProps = { label: string; error?: string; wrapperClassName?: string };

/**
 * A labelled input. Date and datetime-local types open the shadcn date picker; time uses the
 * shadcn time input.
 */
export function TextField({
    label,
    error,
    wrapperClassName,
    id,
    name,
    type,
    ...props
}: ComponentProps<typeof Input> & FieldProps) {
    const fieldId = id ?? name ?? label;

    return (
        <Field
            id={fieldId}
            label={label}
            error={error}
            className={wrapperClassName}
        >
            {type === 'date' || type === 'datetime-local' ? (
                <DateField
                    type={type === 'date' ? 'date' : 'datetime-local'}
                    id={fieldId}
                    name={name}
                    error={error}
                    {...props}
                />
            ) : type === 'time' ? (
                <TimeInput
                    id={fieldId}
                    name={name}
                    aria-invalid={!!error}
                    {...props}
                />
            ) : (
                <Input
                    id={fieldId}
                    name={name}
                    type={type}
                    aria-invalid={!!error}
                    {...props}
                />
            )}
        </Field>
    );
}

function DateField({
    type,
    id,
    name,
    error,
    value,
    defaultValue,
    onChange,
    min,
    max,
    required,
    disabled,
    form,
    placeholder,
    className,
}: ComponentProps<typeof Input> & {
    type: 'date' | 'datetime-local';
    error?: string;
}) {
    const Picker = type === 'date' ? DatePicker : DateTimePicker;

    return (
        <Picker
            id={id}
            name={name}
            form={form}
            value={value === undefined ? undefined : String(value ?? '')}
            defaultValue={
                defaultValue === undefined ? undefined : String(defaultValue)
            }
            onValueChange={
                onChange
                    ? (next) =>
                          onChange({
                              target: { value: next },
                              currentTarget: { value: next },
                          } as ChangeEvent<HTMLInputElement>)
                    : undefined
            }
            min={min === undefined ? undefined : String(min)}
            max={max === undefined ? undefined : String(max)}
            required={required}
            disabled={disabled}
            placeholder={placeholder}
            className={className}
            aria-invalid={!!error}
        />
    );
}

export function SelectField({
    label,
    error,
    wrapperClassName,
    id,
    name,
    ...props
}: SelectControlProps & FieldProps) {
    const fieldId = id ?? name ?? label;

    return (
        <Field
            id={fieldId}
            label={label}
            error={error}
            className={wrapperClassName}
        >
            <SelectControl
                id={fieldId}
                name={name}
                aria-invalid={!!error}
                {...props}
            />
        </Field>
    );
}

export function TextareaField({
    label,
    error,
    wrapperClassName,
    id,
    name,
    ...props
}: ComponentProps<'textarea'> & FieldProps) {
    const fieldId = id ?? name ?? label;

    return (
        <Field
            id={fieldId}
            label={label}
            error={error}
            className={wrapperClassName}
        >
            <Textarea
                id={fieldId}
                name={name}
                aria-invalid={!!error}
                rows={3}
                {...props}
            />
        </Field>
    );
}
