import { useEffect, useRef, useState } from 'react';

/**
 * The value of a custom form control that may be controlled (value + onValueChange) or not
 * (defaultValue). An uncontrolled value goes back to its default when its form is reset, like
 * a native input does.
 */
export function useFieldValue(
    value: string | undefined,
    defaultValue: string,
    onValueChange?: (value: string) => void,
) {
    const [inner, setInner] = useState(defaultValue);
    const inputRef = useRef<HTMLInputElement>(null);
    const current = value ?? inner;

    useEffect(() => {
        const form = inputRef.current?.form;

        if (!form || value !== undefined) {
            return;
        }

        const reset = () => setInner(defaultValue);
        form.addEventListener('reset', reset);

        return () => form.removeEventListener('reset', reset);
    }, [defaultValue, value]);

    const setValue = (next: string) => {
        if (value === undefined) {
            setInner(next);
        }

        onValueChange?.(next);
    };

    return { value: current, setValue, inputRef };
}
