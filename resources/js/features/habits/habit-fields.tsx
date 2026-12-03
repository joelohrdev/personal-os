import { useState } from 'react';
import {
    SelectField,
    TextareaField,
    TextField,
} from '@/components/form-fields';
import InputError from '@/components/input-error';
import type { Habit, HabitSchedule } from '@/types';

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
                onChange={(event) =>
                    setSchedule(event.target.value as HabitSchedule)
                }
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
                                <input
                                    type="checkbox"
                                    name="weekdays[]"
                                    value={index + 1}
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
        'schedule' | 'weekdays' | 'times_per_week' | 'target' | 'unit'
    >,
): string {
    const when =
        habit.schedule === 'daily'
            ? 'Every day'
            : habit.schedule === 'weekdays'
              ? habit.weekdays.map((day) => weekdayNames[day - 1]).join(', ')
              : `${habit.times_per_week}× a week`;

    return habit.unit
        ? `${when} · ${Number(habit.target)} ${habit.unit}`
        : when;
}
