import { useState } from 'react';
import {
    SelectField,
    TextareaField,
    TextField,
} from '@/components/form-fields';
import { label, options } from '@/lib/format';
import type { Goal, GoalFormOptions, GoalLevel } from '@/types';

export function GoalFields({
    goal,
    levels,
    statuses,
    progressModes,
    lifeAreas,
    parentChoices,
    errors,
}: GoalFormOptions & {
    goal?: Goal;
    errors: Record<string, string>;
}) {
    const [level, setLevel] = useState<GoalLevel>(goal?.level ?? 'annual');
    const [mode, setMode] = useState(goal?.progress_mode ?? 'manual');
    const parentLevel = levels.find((option) => option.value === level)?.parent;
    const parents = parentChoices.filter(
        (choice) => choice.level === parentLevel,
    );

    return (
        <div className="grid gap-4 sm:grid-cols-2">
            <TextField
                label="Title"
                id="goal-title"
                name="title"
                required
                defaultValue={goal?.title}
                error={errors.title}
                wrapperClassName="sm:col-span-2"
            />
            <SelectField
                label="Level"
                id="goal-level"
                name="level"
                value={level}
                onChange={(event) => setLevel(event.target.value as GoalLevel)}
                options={levels.map((option) => ({
                    value: option.value,
                    label: option.label,
                }))}
                error={errors.level}
            />
            {parentLevel ? (
                <SelectField
                    key={level}
                    label={`Part of (${levels.find((option) => option.value === parentLevel)?.label.toLowerCase()})`}
                    id="goal-parent"
                    name="parent_id"
                    placeholder="Stands alone"
                    defaultValue={goal?.parent_id ?? ''}
                    options={parents.map((choice) => ({
                        value: choice.id,
                        label: choice.title,
                    }))}
                    error={errors.parent_id}
                />
            ) : (
                <input type="hidden" name="parent_id" value="" />
            )}
            <SelectField
                label="Life area"
                id="goal-life-area"
                name="life_area_id"
                placeholder="None"
                defaultValue={goal?.life_area_id ?? ''}
                options={lifeAreas.map((area) => ({
                    value: area.id,
                    label: area.name,
                }))}
                error={errors.life_area_id}
            />
            {goal && (
                <SelectField
                    label="Status"
                    id="goal-status"
                    name="status"
                    defaultValue={goal.status}
                    options={options(statuses)}
                    error={errors.status}
                />
            )}
            <TextField
                label="Start"
                id="goal-start-on"
                name="start_on"
                type="date"
                defaultValue={goal?.start_on ?? ''}
                error={errors.start_on}
            />
            <TextField
                label="Due"
                id="goal-due-on"
                name="due_on"
                type="date"
                defaultValue={goal?.due_on ?? ''}
                error={errors.due_on}
            />
            <SelectField
                label="Progress is measured by"
                id="goal-progress-mode"
                name="progress_mode"
                value={mode}
                onChange={(event) => setMode(event.target.value)}
                options={progressModes.map((value) => ({
                    value,
                    label:
                        value === 'children' ? 'Goals below it' : label(value),
                }))}
                error={errors.progress_mode}
            />
            {mode === 'metric' && (
                <div className="grid grid-cols-3 gap-2">
                    <TextField
                        label="Start value"
                        id="goal-start-value"
                        name="start_value"
                        type="number"
                        step="any"
                        defaultValue={goal?.start_value ?? ''}
                        error={errors.start_value}
                    />
                    <TextField
                        label="Target"
                        id="goal-target-value"
                        name="target_value"
                        type="number"
                        step="any"
                        required
                        defaultValue={goal?.target_value ?? ''}
                        error={errors.target_value}
                    />
                    <TextField
                        label="Unit"
                        id="goal-unit"
                        name="unit"
                        placeholder="lbs, $, books"
                        defaultValue={goal?.unit ?? ''}
                        error={errors.unit}
                    />
                </div>
            )}
            <TextareaField
                label="Why it matters"
                id="goal-description"
                name="description"
                defaultValue={goal?.description ?? ''}
                error={errors.description}
                wrapperClassName="sm:col-span-2"
            />
        </div>
    );
}
