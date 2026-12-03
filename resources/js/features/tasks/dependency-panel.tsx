import { Form, Link, router } from '@inertiajs/react';
import TaskPlanningController from '@/actions/App/Domains/Tasks/Http/Controllers/TaskPlanningController';
import { SelectField } from '@/components/form-fields';
import { Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { label } from '@/lib/format';
import { destroy } from '@/routes/tasks/dependencies';
import { show } from '@/routes/tasks';
import type { Task } from '@/types';

type Linked = { id: number; title: string; status: string };

export function DependencyPanel({
    task,
    dependencies,
    dependents,
    choices,
    canManage,
}: {
    task: Task;
    dependencies: Linked[];
    dependents: Linked[];
    choices: { id: number; title: string }[];
    canManage: boolean;
}) {
    const open = dependencies.filter(
        (dependency) => !['completed', 'cancelled'].includes(dependency.status),
    );

    return (
        <Section title="Waiting on">
            {open.length > 0 && (
                <p className="text-sm text-muted-foreground">
                    Finish {open.length === 1 ? 'this' : 'these'} first.
                </p>
            )}
            {dependencies.length > 0 && (
                <ul className="divide-y rounded-lg border text-sm">
                    {dependencies.map((dependency) => (
                        <li
                            key={dependency.id}
                            className="flex items-center justify-between gap-3 p-3"
                        >
                            <Link
                                href={show(dependency.id)}
                                className="hover:underline"
                            >
                                {dependency.title}
                            </Link>
                            <span className="flex items-center gap-2 text-muted-foreground">
                                {label(dependency.status)}
                                {canManage && (
                                    <Button
                                        size="sm"
                                        variant="ghost"
                                        onClick={() =>
                                            router.delete(
                                                destroy.url({
                                                    task: task.id,
                                                    dependency: dependency.id,
                                                }),
                                                { preserveScroll: true },
                                            )
                                        }
                                    >
                                        Remove
                                    </Button>
                                )}
                            </span>
                        </li>
                    ))}
                </ul>
            )}
            {canManage && choices.length > 0 && (
                <Form
                    {...TaskPlanningController.addDependency.form(task.id)}
                    options={{ preserveScroll: true }}
                    resetOnSuccess
                    className="flex items-end gap-2"
                >
                    {({ errors, processing }) => (
                        <>
                            <SelectField
                                label="Add a task to wait on"
                                name="depends_on_task_id"
                                placeholder="Choose a task"
                                options={choices.map((choice) => ({
                                    value: choice.id,
                                    label: choice.title,
                                }))}
                                error={errors.depends_on_task_id}
                                wrapperClassName="flex-1"
                            />
                            <Button variant="secondary" disabled={processing}>
                                Add
                            </Button>
                        </>
                    )}
                </Form>
            )}
            {dependents.length > 0 && (
                <p className="text-sm text-muted-foreground">
                    Blocks:{' '}
                    {dependents.map((dependent, index) => (
                        <span key={dependent.id}>
                            {index > 0 && ', '}
                            <Link
                                href={show(dependent.id)}
                                className="underline"
                            >
                                {dependent.title}
                            </Link>
                        </span>
                    ))}
                </p>
            )}
        </Section>
    );
}
