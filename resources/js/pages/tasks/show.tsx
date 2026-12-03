import { Form, Head, Link, router } from '@inertiajs/react';
import TaskController from '@/actions/App/Domains/Tasks/Http/Controllers/TaskController';
import TimeBlockController from '@/actions/App/Domains/Tasks/Http/Controllers/TimeBlockController';
import {
    SelectField,
    TextareaField,
    TextField,
} from '@/components/form-fields';
import InputError from '@/components/input-error';
import { Page, Section } from '@/components/page';
import { ReminderPanel } from '@/features/reminders/reminder-panel';
import { DependencyPanel } from '@/features/tasks/dependency-panel';
import { RepeatPanel } from '@/features/tasks/repeat-panel';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDate, label, options } from '@/lib/format';
import { archive, complete, index, reopen, show } from '@/routes/tasks';
import type { Reminder, Task } from '@/types';

type Props = {
    task: Task;
    completions: { id: number; completed_at: string }[];
    events: { id: number; title: string; local_start_date: string }[];
    calendars: { id: number; name: string }[];
    members: { id: number; name: string }[];
    lifeAreas: { id: number; name: string }[];
    goals: { id: number; title: string }[];
    projects: { id: number; title: string }[];
    statuses: string[];
    priorities: string[];
    reminders: Reminder[];
    recurrence: {
        recurrence_rule: string;
        mode: 'fixed' | 'after_completion';
    } | null;
    dependencies: { id: number; title: string; status: string }[];
    dependents: { id: number; title: string; status: string }[];
    dependencyChoices: { id: number; title: string }[];
    canManage: boolean;
};

export default function TaskShow({
    task,
    completions,
    events,
    calendars,
    members,
    lifeAreas,
    goals,
    projects,
    statuses,
    priorities,
    reminders,
    recurrence,
    dependencies,
    dependents,
    dependencyChoices,
    canManage,
}: Props) {
    const done = task.status === 'completed';

    return (
        <>
            <Head title={task.title} />
            <Page
                title={task.title}
                description={label(task.status)}
                actions={
                    canManage && (
                        <div className="flex gap-2">
                            <Button
                                data-test="toggle-complete-button"
                                onClick={() =>
                                    done || task.status === 'cancelled'
                                        ? router.delete(reopen.url(task.id))
                                        : router.post(complete.url(task.id), {
                                              occurrence: task.due_on,
                                          })
                                }
                            >
                                {done || task.status === 'cancelled'
                                    ? 'Reopen'
                                    : 'Complete'}
                            </Button>
                            <Button
                                variant="ghost"
                                onClick={() =>
                                    router.post(archive.url(task.id))
                                }
                            >
                                Archive
                            </Button>
                        </div>
                    )
                }
            >
                {task.parent && (
                    <p className="text-sm">
                        Subtask of{' '}
                        <Link className="underline" href={show(task.parent.id)}>
                            {task.parent.title}
                        </Link>
                    </p>
                )}

                <Form
                    key={`${task.id}-${task.status}`}
                    {...TaskController.update.form(task.id)}
                    options={{ preserveScroll: true }}
                >
                    {({ errors, processing }) => (
                        <fieldset
                            disabled={!canManage}
                            className="grid gap-4 sm:grid-cols-2"
                        >
                            <TextField
                                label="Title"
                                name="title"
                                required
                                defaultValue={task.title}
                                error={errors.title}
                                wrapperClassName="sm:col-span-2"
                            />
                            <SelectField
                                label="Status"
                                name="status"
                                defaultValue={task.status}
                                options={options(statuses)}
                                error={errors.status}
                            />
                            <SelectField
                                label="Priority"
                                name="priority"
                                defaultValue={task.priority}
                                options={options(priorities)}
                                error={errors.priority}
                            />
                            <TextField
                                label="Planned for"
                                name="scheduled_on"
                                type="date"
                                defaultValue={task.scheduled_on ?? ''}
                                error={errors.scheduled_on}
                            />
                            <TextField
                                label="Due"
                                name="due_on"
                                type="date"
                                defaultValue={task.due_on ?? ''}
                                error={errors.due_on}
                            />
                            <SelectField
                                label="Assigned to"
                                name="assignee_family_member_id"
                                placeholder="Nobody"
                                defaultValue={
                                    task.assignee_family_member_id ?? ''
                                }
                                options={members.map((member) => ({
                                    value: member.id,
                                    label: member.name,
                                }))}
                                error={errors.assignee_family_member_id}
                            />
                            <SelectField
                                label="Life area"
                                name="life_area_id"
                                placeholder="None"
                                defaultValue={task.life_area_id ?? ''}
                                options={lifeAreas.map((area) => ({
                                    value: area.id,
                                    label: area.name,
                                }))}
                                error={errors.life_area_id}
                            />
                            <SelectField
                                label="Project"
                                name="project_id"
                                placeholder="No project"
                                defaultValue={task.project_id ?? ''}
                                options={projects.map((project) => ({
                                    value: project.id,
                                    label: project.title,
                                }))}
                                error={errors.project_id}
                            />
                            <SelectField
                                label="Moves this goal forward"
                                name="goal_id"
                                placeholder="No goal"
                                defaultValue={task.goal_id ?? ''}
                                options={goals.map((goal) => ({
                                    value: goal.id,
                                    label: goal.title,
                                }))}
                                error={errors.goal_id}
                            />
                            <TextField
                                label="Estimate (minutes)"
                                name="estimated_minutes"
                                type="number"
                                min={1}
                                defaultValue={task.estimated_minutes ?? ''}
                                error={errors.estimated_minutes}
                            />
                            <SelectField
                                label="Event"
                                name="event_id"
                                placeholder="No event"
                                defaultValue={task.event_id ?? ''}
                                options={events.map((event) => ({
                                    value: event.id,
                                    label: `${event.title} (${formatDate(event.local_start_date.slice(0, 10))})`,
                                }))}
                                error={errors.event_id}
                                wrapperClassName="sm:col-span-2"
                            />
                            <TextField
                                label="Tags (comma separated)"
                                name="tags"
                                defaultValue={task.tags
                                    ?.map((tag) => tag.name)
                                    .join(', ')}
                                error={errors.tags}
                                wrapperClassName="sm:col-span-2"
                            />
                            <TextareaField
                                label="Notes"
                                name="description"
                                defaultValue={task.description ?? ''}
                                error={errors.description}
                                wrapperClassName="sm:col-span-2"
                            />
                            {canManage && (
                                <div>
                                    <Button disabled={processing}>Save</Button>
                                </div>
                            )}
                        </fieldset>
                    )}
                </Form>

                {!task.parent_id && (
                    <Section title="Subtasks">
                        {task.subtasks && task.subtasks.length > 0 && (
                            <ul className="divide-y rounded-lg border">
                                {task.subtasks.map((subtask) => (
                                    <li key={subtask.id}>
                                        <Link
                                            href={show(subtask.id)}
                                            className="flex justify-between p-3 text-sm hover:bg-accent"
                                        >
                                            <span>{subtask.title}</span>
                                            <span className="text-muted-foreground">
                                                {label(subtask.status)}
                                            </span>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        )}
                        {canManage && (
                            <Form
                                {...TaskController.store.form()}
                                resetOnSuccess
                                options={{ preserveScroll: true }}
                            >
                                {({ errors, processing }) => (
                                    <>
                                        <div className="flex gap-2">
                                            <input
                                                type="hidden"
                                                name="parent_id"
                                                value={task.id}
                                            />
                                            <Input
                                                name="title"
                                                required
                                                aria-label="New subtask"
                                                placeholder="New subtask…"
                                            />
                                            <Button
                                                variant="secondary"
                                                disabled={processing}
                                            >
                                                Add
                                            </Button>
                                        </div>
                                        <InputError
                                            message={
                                                errors.title ?? errors.parent_id
                                            }
                                        />
                                    </>
                                )}
                            </Form>
                        )}
                    </Section>
                )}

                {completions.length > 0 && (
                    <Section title="Completion history">
                        <ul className="text-sm text-muted-foreground">
                            {completions.map((completion) => (
                                <li key={completion.id}>
                                    {new Date(
                                        completion.completed_at,
                                    ).toLocaleString()}
                                </li>
                            ))}
                        </ul>
                    </Section>
                )}
                <RepeatPanel
                    task={task}
                    recurrence={recurrence}
                    canManage={canManage}
                />

                <DependencyPanel
                    task={task}
                    dependencies={dependencies}
                    dependents={dependents}
                    choices={dependencyChoices}
                    canManage={canManage}
                />

                {canManage &&
                    calendars.length > 0 &&
                    task.status !== 'completed' && (
                        <Section title="Block time">
                            <Form
                                {...TimeBlockController.store.form(task.id)}
                                options={{ preserveScroll: true }}
                                className="grid gap-3 sm:grid-cols-4"
                            >
                                {({ errors, processing }) => (
                                    <>
                                        <SelectField
                                            label="Calendar"
                                            id="block-calendar"
                                            name="calendar_id"
                                            options={calendars.map(
                                                (calendar) => ({
                                                    value: calendar.id,
                                                    label: calendar.name,
                                                }),
                                            )}
                                            error={errors.calendar_id}
                                        />
                                        <TextField
                                            label="Date"
                                            id="block-date"
                                            name="date"
                                            type="date"
                                            required
                                            defaultValue={
                                                task.scheduled_on ?? ''
                                            }
                                            error={errors.date}
                                        />
                                        <TextField
                                            label="From"
                                            id="block-start"
                                            name="start_time"
                                            type="time"
                                            required
                                            defaultValue="09:00"
                                            error={errors.start_time}
                                        />
                                        <TextField
                                            label="To"
                                            id="block-end"
                                            name="end_time"
                                            type="time"
                                            required
                                            defaultValue="10:00"
                                            error={errors.end_time}
                                        />
                                        <div className="sm:col-span-4">
                                            <Button
                                                variant="secondary"
                                                disabled={processing}
                                            >
                                                Add to calendar
                                            </Button>
                                        </div>
                                    </>
                                )}
                            </Form>
                        </Section>
                    )}

                <ReminderPanel
                    subjectType="task"
                    subjectId={task.id}
                    reminders={reminders}
                />
            </Page>
        </>
    );
}

TaskShow.layout = { breadcrumbs: [{ title: 'Tasks', href: index() }] };
