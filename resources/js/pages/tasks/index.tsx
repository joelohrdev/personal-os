import { Form, Head, Link } from '@inertiajs/react';
import TaskController from '@/actions/App/Domains/Tasks/Http/Controllers/TaskController';
import InputError from '@/components/input-error';
import { EmptyState, Page } from '@/components/page';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { TaskRow } from '@/features/tasks/task-row';
import { label } from '@/lib/format';
import { index } from '@/routes/tasks';
import type { Paginated, Task } from '@/types';

type Props = {
    view: string;
    views: string[];
    today: string;
    tasks: Paginated<Task>;
    canManage: boolean;
};

export default function TasksIndex({
    view,
    views,
    today,
    tasks,
    canManage,
}: Props) {
    return (
        <>
            <Head title="Tasks" />
            <Page title="Tasks">
                <nav
                    aria-label="Task views"
                    className="flex w-fit flex-wrap gap-0.5 rounded-[1.25rem] bg-secondary p-1 ring-1 ring-border/60 ring-inset"
                >
                    {views.map((item) => (
                        <Button
                            key={item}
                            asChild
                            size="sm"
                            variant={item === view ? 'outline' : 'ghost'}
                        >
                            <Link
                                href={index({ query: { view: item } })}
                                aria-current={
                                    item === view ? 'page' : undefined
                                }
                            >
                                {label(item)}
                            </Link>
                        </Button>
                    ))}
                </nav>

                {canManage && (
                    <Form
                        {...TaskController.store.form()}
                        resetOnSuccess
                        options={{ preserveScroll: true }}
                    >
                        {({ errors, processing }) => (
                            <>
                                <div className="flex gap-2">
                                    <Input
                                        name="title"
                                        required
                                        aria-label="New task"
                                        placeholder="New task…"
                                    />
                                    {view === 'today' && (
                                        <input
                                            type="hidden"
                                            name="scheduled_on"
                                            value={today}
                                        />
                                    )}
                                    <input
                                        type="hidden"
                                        name="status"
                                        value={
                                            view === 'today'
                                                ? 'scheduled'
                                                : [
                                                        'next',
                                                        'waiting',
                                                        'someday',
                                                    ].includes(view)
                                                  ? view
                                                  : 'inbox'
                                        }
                                    />
                                    <Button
                                        disabled={processing}
                                        data-test="add-task-button"
                                    >
                                        Add
                                    </Button>
                                </div>
                                <InputError message={errors.title} />
                            </>
                        )}
                    </Form>
                )}

                {tasks.data.length === 0 ? (
                    <EmptyState>No tasks in this view.</EmptyState>
                ) : (
                    <ul className="divide-y surface">
                        {tasks.data.map((task) => (
                            <TaskRow
                                key={task.id}
                                task={task}
                                today={today}
                                canManage={canManage}
                            />
                        ))}
                    </ul>
                )}

                <div className="flex justify-between">
                    {tasks.prev_page_url ? (
                        <Link
                            href={tasks.prev_page_url}
                            className="text-sm underline"
                        >
                            Previous
                        </Link>
                    ) : (
                        <span />
                    )}
                    {tasks.next_page_url && (
                        <Link
                            href={tasks.next_page_url}
                            className="text-sm underline"
                        >
                            Next
                        </Link>
                    )}
                </div>
            </Page>
        </>
    );
}

TasksIndex.layout = { breadcrumbs: [{ title: 'Tasks', href: index() }] };
