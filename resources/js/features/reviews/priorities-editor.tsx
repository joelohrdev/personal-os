import { Form } from '@inertiajs/react';
import DailyPriorityController from '@/actions/App/Domains/Tasks/Http/Controllers/DailyPriorityController';
import { SelectField, TextField } from '@/components/form-fields';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import type { DailyPriority } from '@/types';

export function PrioritiesEditor({
    date,
    priorities,
    taskChoices,
    canCreateTasks,
}: {
    date: string;
    priorities: DailyPriority[];
    taskChoices: { id: number; title: string }[];
    canCreateTasks: boolean;
}) {
    const options = taskChoices.map((task) => ({
        value: task.id,
        label: task.title,
    }));

    return (
        <Form
            key={priorities.map((priority) => priority.task_id).join('-')}
            {...DailyPriorityController.update.form(date)}
            options={{ preserveScroll: true }}
            className="space-y-3"
        >
            {({ errors, processing }) => (
                <>
                    {[0, 1, 2].map((index) => (
                        <div
                            key={index}
                            className="grid gap-2 rounded-lg border p-3"
                        >
                            <SelectField
                                label={`Priority ${index + 1}`}
                                id={`priority-${index}`}
                                name={`priorities[${index}][task_id]`}
                                placeholder={
                                    canCreateTasks ? 'New task…' : 'None'
                                }
                                defaultValue={priorities[index]?.task_id ?? ''}
                                options={options}
                                error={errors[`priorities.${index}.task_id`]}
                            />
                            {canCreateTasks && (
                                <TextField
                                    label="Or a new task"
                                    id={`priority-title-${index}`}
                                    name={`priorities[${index}][title]`}
                                    maxLength={255}
                                    placeholder="Only used when no task is chosen"
                                    error={errors[`priorities.${index}.title`]}
                                />
                            )}
                        </div>
                    ))}
                    <InputError message={errors.priorities} />
                    <Button
                        size="sm"
                        variant="secondary"
                        disabled={processing}
                        data-test="save-priorities-button"
                    >
                        Save priorities
                    </Button>
                </>
            )}
        </Form>
    );
}
