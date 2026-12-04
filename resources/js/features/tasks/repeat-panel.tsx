import { Form } from '@inertiajs/react';
import { Repeat } from 'lucide-react';
import { useState } from 'react';
import TaskPlanningController from '@/actions/App/Domains/Tasks/Http/Controllers/TaskPlanningController';
import { FormDialog } from '@/components/form-dialog';
import { SelectField, TextField } from '@/components/form-fields';
import InputError from '@/components/input-error';
import { Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { DialogFooter } from '@/components/ui/dialog';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import type { Task } from '@/types';

const frequencies = [
    { value: 'DAILY', label: 'Daily' },
    { value: 'WEEKLY', label: 'Weekly' },
    { value: 'MONTHLY', label: 'Monthly' },
    { value: 'YEARLY', label: 'Yearly' },
];

const weekdays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];

const days = ['MO', 'TU', 'WE', 'TH', 'FR', 'SA', 'SU'];

type Recurrence = {
    recurrence_rule: string;
    mode: 'fixed' | 'after_completion';
} | null;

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
    recurrence: Recurrence;
    canManage: boolean;
}) {
    return (
        <Section title="Repeat">
            <p className="text-sm text-muted-foreground">
                {describe(recurrence)}
            </p>
            {canManage && (
                <div>
                    <FormDialog
                        title="Repeat"
                        trigger={
                            <Button variant="outline" size="sm">
                                <Repeat aria-hidden />
                                Change repeat
                            </Button>
                        }
                    >
                        {(close) => (
                            <RepeatForm
                                task={task}
                                recurrence={recurrence}
                                onSaved={close}
                            />
                        )}
                    </FormDialog>
                </div>
            )}
        </Section>
    );
}

function describe(recurrence: Recurrence): string {
    const rule = parse(recurrence?.recurrence_rule);

    if (!rule.FREQ) {
        return 'Does not repeat.';
    }

    const frequency =
        frequencies.find((option) => option.value === rule.FREQ)?.label ??
        rule.FREQ;
    const interval = Number(rule.INTERVAL ?? 1);
    const onDays = (rule.BYDAY ?? '')
        .split(',')
        .filter(Boolean)
        .map((day) => weekdays[days.indexOf(day)])
        .filter(Boolean);

    return [
        interval > 1 ? `${frequency}, every ${interval}` : frequency,
        onDays.length > 0 && `on ${onDays.join(', ')}`,
        recurrence?.mode === 'after_completion'
            ? 'counted from completion'
            : null,
        rule.UNTIL &&
            `until ${rule.UNTIL.slice(0, 4)}-${rule.UNTIL.slice(4, 6)}-${rule.UNTIL.slice(6, 8)}`,
        rule.COUNT && `${rule.COUNT} times`,
    ]
        .filter(Boolean)
        .join(' · ');
}

function RepeatForm({
    task,
    recurrence,
    onSaved,
}: {
    task: Task;
    recurrence: Recurrence;
    onSaved: () => void;
}) {
    const rule = parse(recurrence?.recurrence_rule);
    const [repeat, setRepeat] = useState<string>(rule.FREQ ?? '');
    const [mode, setMode] = useState(recurrence?.mode ?? 'fixed');
    const chosen = (rule.BYDAY ?? '')
        .split(',')
        .map((day) => days.indexOf(day) + 1);
    const until = rule.UNTIL
        ? `${rule.UNTIL.slice(0, 4)}-${rule.UNTIL.slice(4, 6)}-${rule.UNTIL.slice(6, 8)}`
        : '';

    return (
        <Form
            {...TaskPlanningController.recurrence.form(task.id)}
            options={{ preserveScroll: true }}
            onSuccess={onSaved}
            className="space-y-4"
        >
            {({ errors, processing }) => (
                <>
                    <div className="grid gap-3 sm:grid-cols-2">
                        <SelectField
                            label="Repeats"
                            name="repeat"
                            placeholder="Does not repeat"
                            value={repeat}
                            onValueChange={(event) => setRepeat(event)}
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
                                    <RadioGroup
                                        name="mode"
                                        value={mode}
                                        onValueChange={(value) =>
                                            setMode(
                                                value === 'after_completion'
                                                    ? 'after_completion'
                                                    : 'fixed',
                                            )
                                        }
                                        className="gap-2"
                                    >
                                        <label className="flex items-center gap-2">
                                            <RadioGroupItem value="fixed" />
                                            On a fixed schedule from the due
                                            date
                                        </label>
                                        <label className="flex items-center gap-2">
                                            <RadioGroupItem value="after_completion" />
                                            Counted from when I complete it
                                        </label>
                                    </RadioGroup>
                                </fieldset>
                                {repeat === 'WEEKLY' && mode === 'fixed' && (
                                    <div className="flex flex-wrap gap-3 text-sm sm:col-span-2">
                                        {weekdays.map((day, index) => (
                                            <label
                                                key={day}
                                                className="flex items-center gap-1"
                                            >
                                                <Checkbox
                                                    name="repeat_weekdays[]"
                                                    value={String(index + 1)}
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
                    </div>
                    <DialogFooter>
                        <Button
                            disabled={processing}
                            data-test="save-repeat-button"
                        >
                            Save repeat
                        </Button>
                    </DialogFooter>
                </>
            )}
        </Form>
    );
}
