import { SelectField, TextField } from '@/components/form-fields';
import type { CalendarSummary } from '@/types';

export function CalendarFields({
    calendar,
    timezones,
    defaultTimezone,
    errors,
}: {
    calendar?: CalendarSummary;
    timezones: string[];
    defaultTimezone: string;
    errors: Record<string, string>;
}) {
    const suffix = calendar?.id ?? 'new';

    return (
        <div className="grid gap-3 sm:grid-cols-[1fr_auto_1fr]">
            <TextField
                label="Name"
                id={`name-${suffix}`}
                name="name"
                required
                maxLength={100}
                placeholder="Family"
                defaultValue={calendar?.name}
                error={errors.name}
            />
            <TextField
                label="Color"
                id={`color-${suffix}`}
                name="color"
                type="color"
                className="h-9 w-20 p-1"
                defaultValue={calendar?.color ?? '#2563eb'}
                error={errors.color}
            />
            <SelectField
                label="Time zone"
                id={`timezone-${suffix}`}
                name="timezone"
                defaultValue={calendar?.timezone ?? defaultTimezone}
                options={timezones.map((value) => ({ value, label: value }))}
                error={errors.timezone}
            />
        </div>
    );
}
