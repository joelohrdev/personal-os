import type { ComponentProps, PropsWithChildren } from 'react';
import InputError from '@/components/input-error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';

const control =
    'w-full rounded-md border border-input bg-background px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:opacity-50';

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

export function TextField({
    label,
    error,
    wrapperClassName,
    id,
    name,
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
            <Input id={fieldId} name={name} aria-invalid={!!error} {...props} />
        </Field>
    );
}

export function SelectField({
    label,
    error,
    wrapperClassName,
    id,
    name,
    options,
    placeholder,
    ...props
}: ComponentProps<'select'> &
    FieldProps & {
        options: { value: string | number; label: string }[];
        placeholder?: string;
    }) {
    const fieldId = id ?? name ?? label;

    return (
        <Field
            id={fieldId}
            label={label}
            error={error}
            className={wrapperClassName}
        >
            <select
                id={fieldId}
                name={name}
                aria-invalid={!!error}
                className={cn(control, 'h-9')}
                {...props}
            >
                {placeholder !== undefined && (
                    <option value="">{placeholder}</option>
                )}
                {options.map((option) => (
                    <option key={option.value} value={option.value}>
                        {option.label}
                    </option>
                ))}
            </select>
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
            <textarea
                id={fieldId}
                name={name}
                aria-invalid={!!error}
                rows={3}
                className={cn(control, 'py-2')}
                {...props}
            />
        </Field>
    );
}
