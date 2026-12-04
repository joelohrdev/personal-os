import { Form } from '@inertiajs/react';
import DailyPriorityController from '@/actions/App/Domains/Tasks/Http/Controllers/DailyPriorityController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import type { DailyPriority } from '@/types';

/** Unfinished priorities move only when the user picks them. */
export function CarryOver({
    date,
    priorities,
}: {
    date: string;
    priorities: DailyPriority[];
}) {
    const unfinished = priorities.filter(
        (priority) =>
            !['completed', 'cancelled'].includes(priority.task.status),
    );

    if (unfinished.length === 0) {
        return null;
    }

    return (
        <Form
            {...DailyPriorityController.carryOver.form(date)}
            options={{ preserveScroll: true }}
            className="space-y-2 surface p-3"
        >
            {({ errors, processing }) => (
                <>
                    <p className="text-sm font-medium">Unfinished priorities</p>
                    {unfinished.map((priority) => (
                        <label
                            key={priority.id}
                            className="flex items-center gap-2 text-sm"
                        >
                            <Checkbox
                                name="task_ids[]"
                                value={String(priority.task_id)}
                            />
                            {priority.task.title}
                        </label>
                    ))}
                    <InputError message={errors.task_ids} />
                    <Button size="sm" variant="secondary" disabled={processing}>
                        Move selected to tomorrow
                    </Button>
                </>
            )}
        </Form>
    );
}
