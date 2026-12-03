import { useState } from 'react';
import { SelectField, TextField } from '@/components/form-fields';
import InputError from '@/components/input-error';
import type { CalendarEventForm } from '@/types';

const frequencies = [
    { value: 'DAILY', label: 'Every day' },
    { value: 'WEEKLY', label: 'Every week' },
    { value: 'MONTHLY', label: 'Every month (same date)' },
    { value: 'YEARLY', label: 'Every year' },
];

const weekdays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];

export function RepeatFields({
    event,
    errors,
}: {
    event?: CalendarEventForm;
    errors: Record<string, string>;
}) {
    const [repeat, setRepeat] = useState(event?.repeat ?? '');

    return (
        <fieldset className="grid gap-4 sm:col-span-2 sm:grid-cols-2">
            <legend className="sr-only">Repeat</legend>
            <SelectField
                label="Repeat"
                name="repeat"
                placeholder="Does not repeat"
                value={repeat}
                onChange={(changed) => setRepeat(changed.target.value)}
                options={frequencies}
                error={errors.repeat}
            />
            {repeat && (
                <>
                    <TextField
                        label="Every how many?"
                        name="repeat_interval"
                        type="number"
                        min={1}
                        max={99}
                        defaultValue={event?.repeat_interval ?? 1}
                        error={errors.repeat_interval}
                    />
                    {repeat === 'WEEKLY' && (
                        <div className="sm:col-span-2">
                            <p className="mb-2 text-sm font-medium">On</p>
                            <div className="flex flex-wrap gap-3">
                                {weekdays.map((day, index) => (
                                    <label
                                        key={day}
                                        className="flex items-center gap-1 text-sm"
                                    >
                                        <input
                                            type="checkbox"
                                            name="repeat_weekdays[]"
                                            value={index + 1}
                                            defaultChecked={event?.repeat_weekdays.includes(
                                                index + 1,
                                            )}
                                        />
                                        {day}
                                    </label>
                                ))}
                            </div>
                            <InputError message={errors.repeat_weekdays} />
                        </div>
                    )}
                    <TextField
                        label="Until (optional)"
                        name="repeat_until"
                        type="date"
                        defaultValue={event?.repeat_until ?? ''}
                        error={errors.repeat_until}
                    />
                    <TextField
                        label="Or number of times (optional)"
                        name="repeat_count"
                        type="number"
                        min={1}
                        max={999}
                        defaultValue={event?.repeat_count ?? ''}
                        error={errors.repeat_count}
                    />
                </>
            )}
        </fieldset>
    );
}
