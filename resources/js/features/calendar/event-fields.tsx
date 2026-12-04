import { Check } from 'lucide-react';
import { useState } from 'react';
import {
    SelectField,
    TextareaField,
    TextField,
} from '@/components/form-fields';
import InputError from '@/components/input-error';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { RepeatFields } from '@/features/calendar/repeat-fields';
import { options } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { CalendarEventForm, CalendarSummary } from '@/types';

export function EventFields({
    event,
    date,
    timezone,
    timezones,
    categories,
    calendars,
    members,
    errors,
    oneOccurrence = false,
}: {
    event?: CalendarEventForm;
    date: string;
    timezone: string;
    timezones: string[];
    categories: string[];
    calendars: CalendarSummary[];
    members: { id: number; name: string }[];
    errors: Record<string, string>;
    oneOccurrence?: boolean;
}) {
    const [allDay, setAllDay] = useState(event?.all_day ?? false);

    return (
        <div className="grid gap-4 sm:grid-cols-2">
            <TextField
                label="Title"
                name="title"
                required
                defaultValue={event?.title}
                error={errors.title}
                wrapperClassName="sm:col-span-2"
            />
            <SelectField
                label="Calendar"
                name="calendar_id"
                defaultValue={event?.calendar_id ?? calendars[0]?.id}
                options={calendars.map((calendar) => ({
                    value: calendar.id,
                    label: calendar.name,
                }))}
                error={errors.calendar_id}
            />
            <div className="flex items-end gap-2 pb-2">
                <input
                    type="hidden"
                    name="all_day"
                    value={allDay ? '1' : '0'}
                />
                <Checkbox
                    id="all_day"
                    checked={allDay}
                    onCheckedChange={(checked) => setAllDay(checked === true)}
                />
                <Label htmlFor="all_day">All day</Label>
            </div>
            <TextField
                label="Starts on"
                name="start_date"
                type="date"
                required
                defaultValue={event?.start_date ?? date}
                error={errors.start_date}
            />
            {allDay ? (
                <span className="hidden sm:block" />
            ) : (
                <TextField
                    label="Start time"
                    name="start_time"
                    type="time"
                    required
                    defaultValue={event?.start_time ?? '09:00'}
                    error={errors.start_time}
                />
            )}
            <TextField
                label="Ends on"
                name="end_date"
                type="date"
                required
                defaultValue={event?.end_date ?? date}
                error={errors.end_date}
            />
            {allDay ? (
                <span className="hidden sm:block" />
            ) : (
                <TextField
                    label="End time"
                    name="end_time"
                    type="time"
                    required
                    defaultValue={event?.end_time ?? '10:00'}
                    error={errors.end_time}
                />
            )}
            <SelectField
                label="Time zone"
                name="timezone"
                defaultValue={event?.timezone ?? timezone}
                options={timezones.map((value) => ({ value, label: value }))}
                error={errors.timezone}
            />
            <TextField
                label="Location"
                name="location"
                defaultValue={event?.location ?? ''}
                error={errors.location}
            />
            {members.length > 0 && (
                <fieldset className="sm:col-span-2">
                    <legend className="mb-2 text-sm font-medium">People</legend>
                    <div className="flex flex-wrap gap-4">
                        {members.map((member) => (
                            <label
                                key={member.id}
                                className="flex items-center gap-2 text-sm"
                            >
                                <Checkbox
                                    name="family_member_ids[]"
                                    value={String(member.id)}
                                    defaultChecked={event?.family_member_ids.includes(
                                        member.id,
                                    )}
                                />
                                {member.name}
                            </label>
                        ))}
                    </div>
                    <InputError message={errors.family_member_ids} />
                </fieldset>
            )}
            {!oneOccurrence && <RepeatFields event={event} errors={errors} />}
            {!oneOccurrence && (
                <EventColorField
                    defaultColor={event?.color ?? null}
                    error={errors.color}
                />
            )}
            <SelectField
                label="Category"
                name="category"
                defaultValue={event?.category ?? 'general'}
                options={options(categories)}
                error={errors.category}
            />
            <TextareaField
                label="Notes"
                name="notes"
                defaultValue={event?.notes ?? ''}
                error={errors.notes}
                wrapperClassName="sm:col-span-2"
            />
        </div>
    );
}

/** Colours offered for an event's background, alongside its calendar's own colour. */
const eventColors = [
    { value: '#dc2626', label: 'Red' },
    { value: '#ea580c', label: 'Orange' },
    { value: '#d97706', label: 'Amber' },
    { value: '#16a34a', label: 'Green' },
    { value: '#0d9488', label: 'Teal' },
    { value: '#2563eb', label: 'Blue' },
    { value: '#7c3aed', label: 'Purple' },
    { value: '#db2777', label: 'Pink' },
    { value: '#78716c', label: 'Grey' },
];

/**
 * Pick the colour the event is drawn in. Leaving it on "Calendar" keeps the calendar's
 * colour; a custom colour can be chosen with the last swatch.
 */
function EventColorField({
    defaultColor,
    error,
}: {
    defaultColor: string | null;
    error?: string;
}) {
    const [color, setColor] = useState(defaultColor ?? '');
    const isCustom =
        color !== '' && !eventColors.some((option) => option.value === color);
    const swatch =
        'relative flex size-7 items-center justify-center rounded-full ring-offset-2 ring-offset-background outline-none focus-visible:ring-2 focus-visible:ring-ring';

    return (
        <fieldset className="sm:col-span-2">
            <legend className="mb-2 text-sm font-medium">Color</legend>
            <input type="hidden" name="color" value={color} />
            <div className="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    onClick={() => setColor('')}
                    aria-pressed={color === ''}
                    className={cn(
                        'h-7 rounded-full border px-3 text-xs',
                        color === ''
                            ? 'border-foreground bg-accent font-medium'
                            : 'text-muted-foreground hover:bg-accent',
                    )}
                >
                    Calendar
                </button>
                {eventColors.map((option) => (
                    <button
                        key={option.value}
                        type="button"
                        title={option.label}
                        aria-label={option.label}
                        aria-pressed={color === option.value}
                        onClick={() => setColor(option.value)}
                        className={cn(
                            swatch,
                            color === option.value && 'ring-2 ring-foreground',
                        )}
                        style={{ backgroundColor: option.value }}
                    >
                        {color === option.value && (
                            <Check aria-hidden className="size-4 text-white" />
                        )}
                    </button>
                ))}
                <label
                    title="Custom color"
                    className={cn(
                        swatch,
                        'cursor-pointer overflow-hidden border',
                        isCustom && 'ring-2 ring-foreground',
                    )}
                    style={{
                        background: isCustom
                            ? color
                            : 'conic-gradient(#dc2626, #d97706, #16a34a, #2563eb, #7c3aed, #db2777, #dc2626)',
                    }}
                >
                    <span className="sr-only">Custom color</span>
                    {isCustom && (
                        <Check aria-hidden className="size-4 text-white" />
                    )}
                    <input
                        type="color"
                        value={isCustom ? color : '#2563eb'}
                        onChange={(event) => setColor(event.target.value)}
                        className="absolute inset-0 cursor-pointer opacity-0"
                    />
                </label>
            </div>
            <InputError message={error} />
        </fieldset>
    );
}
