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
                                <input
                                    type="checkbox"
                                    name="family_member_ids[]"
                                    value={member.id}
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
