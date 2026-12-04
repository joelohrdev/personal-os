import { Form, Head, Link } from '@inertiajs/react';
import { useEffect, useRef } from 'react';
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
    const viewsRow = useRef<HTMLDivElement>(null);

    /** Bring the chosen view into sight on the sideways-scrolling row of views. */
    useEffect(() => {
        const frame = requestAnimationFrame(() => {
            const row = viewsRow.current;
            const current = row?.querySelector<HTMLElement>(
                '[aria-current="page"]',
            );

            if (row && current) {
                row.scrollLeft =
                    current.offsetLeft -
                    row.clientWidth / 2 +
                    current.offsetWidth / 2;
            }
        });

        return () => cancelAnimationFrame(frame);
    }, [view]);

    return (
        <>
            <Head title="Tasks" />
            <Page title="Tasks">
                {/* On phones the views sit on one line that scrolls sideways, running to the screen edges. */}
                <div
                    ref={viewsRow}
                    className="relative -mx-4 [scrollbar-width:none] overflow-x-auto px-4 md:mx-0 md:overflow-visible md:px-0 [&::-webkit-scrollbar]:hidden"
                >
                    <nav
                        aria-label="Task views"
                        className="flex w-max gap-0.5 rounded-md border bg-card p-0.5 md:flex-wrap"
                    >
                        {views.map((item) => (
                            <Button
                                key={item}
                                asChild
                                size="sm"
                                variant={item === view ? 'secondary' : 'ghost'}
                            >
                                <Link
                                    href={index({ query: { view: item } })}
                                    preserveScroll
                                    aria-current={
                                        item === view ? 'page' : undefined
                                    }
                                >
                                    {label(item)}
                                </Link>
                            </Button>
                        ))}
                    </nav>
                </div>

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
