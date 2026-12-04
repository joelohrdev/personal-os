import { useState } from 'react';
import {
    SelectField,
    TextareaField,
    TextField,
} from '@/components/form-fields';
import InputError from '@/components/input-error';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import type { Habit, HabitDay, HabitSchedule } from '@/types';

const weekdayNames = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];

const scheduleLabels: Record<HabitSchedule, string> = {
    daily: 'Every day',
    weekdays: 'On chosen days',
    weekly: 'A number of times a week',
};

export function HabitFields({
    habit,
    today,
    schedules,
    lifeAreas,
    goals,
    errors,
}: {
    habit?: Habit;
    today: string;
    schedules: HabitSchedule[];
    lifeAreas: { id: number; name: string }[];
    goals: { id: number; title: string }[];
    errors: Record<string, string>;
}) {
    const [schedule, setSchedule] = useState<HabitSchedule>(
        habit?.schedule ?? 'daily',
    );

    return (
        <div className="grid gap-4 sm:grid-cols-2">
            <TextField
                label="Habit"
                id="habit-name"
                name="name"
                required
                defaultValue={habit?.name}
                placeholder="Walk, read, stretch"
                error={errors.name}
            />
            <SelectField
                label="Schedule"
                id="habit-schedule"
                name="schedule"
                value={schedule}
                onValueChange={(event) => setSchedule(event as HabitSchedule)}
                options={schedules.map((value) => ({
                    value,
                    label: scheduleLabels[value],
                }))}
                error={errors.schedule}
            />
            {schedule === 'weekdays' && (
                <fieldset className="sm:col-span-2">
                    <legend className="mb-1 text-sm font-medium">Days</legend>
                    <div className="flex flex-wrap gap-3">
                        {weekdayNames.map((name, index) => (
                            <label
                                key={name}
                                className="flex items-center gap-1 text-sm"
                            >
                                <Checkbox
                                    name="weekdays[]"
                                    value={String(index + 1)}
                                    defaultChecked={habit?.weekdays.includes(
                                        index + 1,
                                    )}
                                />
                                {name}
                            </label>
                        ))}
                    </div>
                    <InputError message={errors.weekdays} />
                </fieldset>
            )}
            {schedule === 'weekly' && (
                <TextField
                    label="Times per week"
                    id="habit-times"
                    name="times_per_week"
                    type="number"
                    min={1}
                    max={7}
                    required
                    defaultValue={habit?.times_per_week ?? 3}
                    error={errors.times_per_week}
                />
            )}
            <div className="grid grid-cols-2 gap-2">
                <TextField
                    label="Daily target"
                    id="habit-target"
                    name="target"
                    type="number"
                    step="any"
                    min={0.01}
                    required
                    defaultValue={habit?.target ?? 1}
                    error={errors.target}
                />
                <TextField
                    label="Unit"
                    id="habit-unit"
                    name="unit"
                    placeholder="minutes, pages"
                    defaultValue={habit?.unit ?? ''}
                    error={errors.unit}
                />
            </div>
            <div className="flex items-start gap-2 sm:col-span-2">
                <input type="hidden" name="tracks_reading" value="0" />
                <Checkbox
                    id="habit-tracks-reading"
                    name="tracks_reading"
                    value="1"
                    className="mt-0.5"
                    defaultChecked={habit?.tracks_reading ?? false}
                />
                <Label
                    htmlFor="habit-tracks-reading"
                    className="leading-snug font-normal"
                >
                    Count my reading time from Books. Each day fills in from the
                    minutes you save, and the target is in minutes.
                </Label>
            </div>
            <TextField
                label="Starts"
                id="habit-starts"
                name="starts_on"
                type="date"
                required
                defaultValue={habit?.starts_on ?? today}
                error={errors.starts_on}
            />
            <SelectField
                label="Life area"
                id="habit-life-area"
                name="life_area_id"
                placeholder="None"
                defaultValue={habit?.life_area_id ?? ''}
                options={lifeAreas.map((area) => ({
                    value: area.id,
                    label: area.name,
                }))}
                error={errors.life_area_id}
            />
            <SelectField
                label="Supports goal"
                id="habit-goal"
                name="goal_id"
                placeholder="No goal"
                defaultValue={habit?.goal_id ?? ''}
                options={goals.map((goal) => ({
                    value: goal.id,
                    label: goal.title,
                }))}
                error={errors.goal_id}
            />
            <TextareaField
                label="Why"
                id="habit-description"
                name="description"
                defaultValue={habit?.description ?? ''}
                error={errors.description}
                wrapperClassName="sm:col-span-2"
            />
        </div>
    );
}

export function describeSchedule(
    habit: Pick<
        Habit,
        | 'schedule'
        | 'weekdays'
        | 'times_per_week'
        | 'target'
        | 'unit'
        | 'tracks_reading'
    >,
): string {
    const when =
        habit.schedule === 'daily'
            ? 'Every day'
            : habit.schedule === 'weekdays'
              ? habit.weekdays.map((day) => weekdayNames[day - 1]).join(', ')
              : `${habit.times_per_week}× a week`;

    const goal = habitGoal(habit);

    return goal ? `${when} · ${goal}` : when;
}

/** How much a habit asks for each time, e.g. "30 minutes", or null for a plain yes/no habit. */
export function habitGoal(
    habit: Pick<Habit, 'target' | 'unit'>,
): string | null {
    const amount = Number(habit.target);

    if (habit.unit) {
        return `${amount} ${habit.unit}`;
    }

    return amount > 1 ? `${amount} times` : null;
}

/**
 * Today's progress toward the goal, like "12 of 30 minutes", or just the goal before anything is
 * logged or once it is met. Reading habits say where their minutes come from.
 */
export function habitProgress(
    habit: Pick<Habit, 'target' | 'unit' | 'tracks_reading'> & {
        today: HabitDay;
    },
): string | null {
    const goal = habitGoal(habit);
    const logged =
        habit.today.value !== null && !habit.today.done && habit.unit
            ? `${Number(habit.today.value)} of ${goal}`
            : goal;

    return habit.tracks_reading && logged ? `${logged} · from Books` : logged;
}
