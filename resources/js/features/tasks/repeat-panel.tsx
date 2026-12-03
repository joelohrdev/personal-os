import { Form } from '@inertiajs/react';
import { useState } from 'react';
import TaskPlanningController from '@/actions/App/Domains/Tasks/Http/Controllers/TaskPlanningController';
import { SelectField, TextField } from '@/components/form-fields';
import InputError from '@/components/input-error';
import { Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import type { Task } from '@/types';

const frequencies = [
    { value: 'DAILY', label: 'Daily' },
    { value: 'WEEKLY', label: 'Weekly' },
    { value: 'MONTHLY', label: 'Monthly' },
    { value: 'YEARLY', label: 'Yearly' },
];

const weekdays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];

const parse = (rule: string | undefined) =>
    Object.fromEntries(
        (rule ?? '')
            .split(';')
            .filter(Boolean)
            .map((part) => part.split('=') as [string, string]),
    );

export function RepeatPanel({
    task,
    recurrence,
    canManage,
}: {
    task: Task;
    recurrence: {
        recurrence_rule: string;
        mode: 'fixed' | 'after_completion';
    } | null;
    canManage: boolean;
}) {
    const rule = parse(recurrence?.recurrence_rule);
    const [repeat, setRepeat] = useState<string>(rule.FREQ ?? '');
    const [mode, setMode] = useState(recurrence?.mode ?? 'fixed');
    const days = ['MO', 'TU', 'WE', 'TH', 'FR', 'SA', 'SU'];
    const chosen = (rule.BYDAY ?? '')
        .split(',')
        .map((day) => days.indexOf(day) + 1);
    const until = rule.UNTIL
        ? `${rule.UNTIL.slice(0, 4)}-${rule.UNTIL.slice(4, 6)}-${rule.UNTIL.slice(6, 8)}`
        : '';

    return (
        <Section title="Repeat">
            <Form
                {...TaskPlanningController.recurrence.form(task.id)}
                options={{ preserveScroll: true }}
            >
                {({ errors, processing }) => (
                    <fieldset
                        disabled={!canManage}
                        className="grid gap-3 sm:grid-cols-2"
                    >
                        <SelectField
                            label="Repeats"
                            name="repeat"
                            placeholder="Does not repeat"
                            value={repeat}
                            onChange={(event) => setRepeat(event.target.value)}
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
                                    defaultValue={rule.INTERVAL ?? 1}
                                    error={errors.repeat_interval}
                                />
                                <fieldset className="flex flex-col gap-1 text-sm sm:col-span-2">
                                    <legend className="mb-1 font-medium">
                                        Next due date
                                    </legend>
                                    <label className="flex items-center gap-2">
                                        <input
                                            type="radio"
                                            name="mode"
                                            value="fixed"
                                            checked={mode === 'fixed'}
                                            onChange={() => setMode('fixed')}
                                        />
                                        On a fixed schedule from the due date
                                    </label>
                                    <label className="flex items-center gap-2">
                                        <input
                                            type="radio"
                                            name="mode"
                                            value="after_completion"
                                            checked={
                                                mode === 'after_completion'
                                            }
                                            onChange={() =>
                                                setMode('after_completion')
                                            }
                                        />
                                        Counted from when I complete it
                                    </label>
                                </fieldset>
                                {repeat === 'WEEKLY' && mode === 'fixed' && (
                                    <div className="flex flex-wrap gap-3 text-sm sm:col-span-2">
                                        {weekdays.map((day, index) => (
                                            <label
                                                key={day}
                                                className="flex items-center gap-1"
                                            >
                                                <input
                                                    type="checkbox"
                                                    name="repeat_weekdays[]"
                                                    value={index + 1}
                                                    defaultChecked={chosen.includes(
                                                        index + 1,
                                                    )}
                                                />
                                                {day}
                                            </label>
                                        ))}
                                    </div>
                                )}
                                {mode === 'fixed' && (
                                    <>
                                        <TextField
                                            label="Until (optional)"
                                            name="repeat_until"
                                            type="date"
                                            defaultValue={until}
                                            error={errors.repeat_until}
                                        />
                                        <TextField
                                            label="Or number of times (optional)"
                                            name="repeat_count"
                                            type="number"
                                            min={1}
                                            max={999}
                                            defaultValue={rule.COUNT ?? ''}
                                            error={errors.repeat_count}
                                        />
                                    </>
                                )}
                            </>
                        )}
                        <InputError message={errors.mode} />
                        {canManage && (
                            <div className="sm:col-span-2">
                                <Button
                                    size="sm"
                                    variant="secondary"
                                    disabled={processing}
                                    data-test="save-repeat-button"
                                >
                                    Save repeat
                                </Button>
                            </div>
                        )}
                    </fieldset>
                )}
            </Form>
        </Section>
    );
}
