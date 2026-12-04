import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useFieldValue } from '@/hooks/use-field-value';
import { cn } from '@/lib/utils';

/** Radix items cannot hold an empty value, so "none" travels under this key. */
const NONE = '__none__';

export type SelectOption = { value: string | number; label: string };

export type SelectControlProps = {
    id?: string;
    name?: string;
    form?: string;
    options: SelectOption[];
    /** Adds a first choice with an empty value, like `<option value="">`. */
    placeholder?: string;
    value?: string | number | null;
    defaultValue?: string | number | null;
    onValueChange?: (value: string) => void;
    disabled?: boolean;
    size?: 'sm' | 'default';
    className?: string;
    'aria-invalid'?: boolean;
    'aria-label'?: string;
};

/**
 * A shadcn select that submits its value under `name`, like a native select. Without a
 * placeholder it starts on the first option, as a native select does.
 */
export function SelectControl({
    id,
    name,
    form,
    options,
    placeholder,
    value,
    defaultValue,
    onValueChange,
    disabled,
    size,
    className,
    'aria-invalid': invalid,
    'aria-label': ariaLabel,
}: SelectControlProps) {
    const initial =
        defaultValue !== undefined && defaultValue !== null
            ? String(defaultValue)
            : placeholder === undefined
              ? String(options[0]?.value ?? '')
              : '';
    const field = useFieldValue(
        value === undefined || value === null ? undefined : String(value),
        initial,
        onValueChange,
    );
    const hasEmptyChoice =
        placeholder !== undefined ||
        options.some((option) => String(option.value) === '');

    return (
        <>
            <Select
                value={
                    field.value === ''
                        ? hasEmptyChoice
                            ? NONE
                            : ''
                        : field.value
                }
                onValueChange={(next) =>
                    field.setValue(next === NONE ? '' : next)
                }
                disabled={disabled}
            >
                <SelectTrigger
                    id={id}
                    size={size}
                    aria-invalid={invalid}
                    aria-label={ariaLabel}
                    className={cn('w-full', className)}
                >
                    <SelectValue placeholder={placeholder ?? 'Choose…'} />
                </SelectTrigger>
                <SelectContent>
                    {placeholder !== undefined && (
                        <SelectItem value={NONE}>{placeholder}</SelectItem>
                    )}
                    {options.map((option) => (
                        <SelectItem
                            key={option.value}
                            value={
                                String(option.value) === ''
                                    ? NONE
                                    : String(option.value)
                            }
                        >
                            {option.label}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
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
