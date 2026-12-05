import { Form, Head, Link, router } from '@inertiajs/react';
import { CalendarPlus, Pencil, Star } from 'lucide-react';
import TaskController from '@/actions/App/Domains/Tasks/Http/Controllers/TaskController';
import TimeBlockController from '@/actions/App/Domains/Tasks/Http/Controllers/TimeBlockController';
import { FormDialog } from '@/components/form-dialog';
import {
    SelectField,
    TextareaField,
    TextField,
} from '@/components/form-fields';
import InputError from '@/components/input-error';
import { Page, Section } from '@/components/page';
import { saveInBackground } from '@/hooks/use-instant';
import { ReminderPanel } from '@/features/reminders/reminder-panel';
import { DependencyPanel } from '@/features/tasks/dependency-panel';
import { isImportant } from '@/features/tasks/important-toggle';
import { RepeatPanel } from '@/features/tasks/repeat-panel';
import { Button } from '@/components/ui/button';
import { DialogFooter } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { formatDate, label, options } from '@/lib/format';
import { cn } from '@/lib/utils';
import { archive, complete, index, reopen, show, update } from '@/routes/tasks';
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
    const changeTask = (
        changes: Partial<Task>,
        method: 'post' | 'patch' | 'delete',
        url: string,
        data = {},
    ) => {
        void saveInBackground(method, url, data, {
            optimistic: (props) => ({
                task: { ...(props.task as Task), ...changes },
            }),
        });
    };

    return (
        <>
            <Head title={task.title} />
            <Page
                title={task.title}
                description={
                    isImportant(task)
                        ? `Important · ${label(task.status)}`
                        : label(task.status)
                }
                actions={
                    canManage && (
                        <div className="flex flex-wrap gap-2">
                            <Button
                                variant="ghost"
                                size="sm"
                                onClick={() =>
                                    router.post(archive.url(task.id))
                                }
                            >
                                Archive
                            </Button>
                            <Button
                                variant="outline"
                                size="sm"
                                aria-pressed={isImportant(task)}
                                onClick={() => {
                                    const priority = isImportant(task)
                                        ? 'normal'
                                        : 'high';
                                    changeTask(
                                        { priority },
                                        'patch',
                                        update.url(task.id),
                                        { priority },
                                    );
                                }}
                            >
                                <Star
                                    aria-hidden
                                    className={cn(
                                        isImportant(task) &&
                                            'fill-amber-500 text-amber-500',
                                    )}
                                />
                                {isImportant(task)
                                    ? 'Important'
                                    : 'Mark important'}
                            </Button>
                            <EditTaskDialog
                                task={task}
                                events={events}
                                members={members}
                                lifeAreas={lifeAreas}
                                goals={goals}
                                projects={projects}
                                statuses={statuses}
                                priorities={priorities}
                            />
                            {calendars.length > 0 &&
                                task.status !== 'completed' && (
                                    <BlockTimeDialog
                                        task={task}
                                        calendars={calendars}
                                    />
                                )}
                            <Button
                                size="sm"
                                data-test="toggle-complete-button"
                                onClick={() =>
                                    done || task.status === 'cancelled'
                                        ? changeTask(
                                              { status: 'next' },
                                              'delete',
                                              reopen.url(task.id),
                                          )
                                        : changeTask(
                                              { status: 'completed' },
                                              'post',
                                              complete.url(task.id),
                                              { occurrence: task.due_on },
                                          )
                                }
                            >
                                {done || task.status === 'cancelled'
                                    ? 'Reopen'
                                    : 'Complete'}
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

                <TaskFacts
                    task={task}
                    events={events}
                    lifeAreas={lifeAreas}
                    goals={goals}
                    projects={projects}
                />

                {!task.parent_id && (
                    <Section title="Subtasks">
                        {task.subtasks && task.subtasks.length > 0 && (
                            <ul className="divide-y surface">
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

                <ReminderPanel
                    subjectType="task"
                    subjectId={task.id}
                    reminders={reminders}
                />
            </Page>
        </>
    );
}

type TaskChoices = Pick<
    Props,
    | 'events'
    | 'members'
    | 'lifeAreas'
    | 'goals'
    | 'projects'
    | 'statuses'
    | 'priorities'
>;

function Fact({ name, value }: { name: string; value: string | null }) {
    if (!value) {
        return null;
    }

    return (
        <div>
            <dt className="text-xs text-muted-foreground">{name}</dt>
            <dd className="text-sm">{value}</dd>
        </div>
    );
}

function TaskFacts({
    task,
    events,
    lifeAreas,
    goals,
    projects,
}: { task: Task } & Pick<
    TaskChoices,
    'events' | 'lifeAreas' | 'goals' | 'projects'
>) {
    const event = events.find((choice) => choice.id === task.event_id);
    const tags = task.tags?.map((tag) => tag.name).join(', ');

    return (
        <div className="space-y-3">
            <dl className="grid grid-cols-2 gap-3 surface p-4 sm:grid-cols-3">
                <Fact name="Priority" value={label(task.priority)} />
                <Fact
                    name="Planned for"
                    value={task.scheduled_on && formatDate(task.scheduled_on)}
                />
                <Fact
                    name="Due"
                    value={task.due_on && formatDate(task.due_on)}
                />
                <Fact name="Assigned to" value={task.assignee?.name ?? null} />
                <Fact
                    name="Life area"
                    value={
                        lifeAreas.find((area) => area.id === task.life_area_id)
                            ?.name ?? null
                    }
                />
                <Fact
                    name="Project"
                    value={
                        projects.find(
                            (project) => project.id === task.project_id,
                        )?.title ?? null
                    }
                />
                <Fact
                    name="Goal"
                    value={
                        goals.find((goal) => goal.id === task.goal_id)?.title ??
                        null
                    }
                />
                <Fact
                    name="Estimate"
                    value={
                        task.estimated_minutes
                            ? `${task.estimated_minutes} minutes`
                            : null
                    }
                />
                <Fact name="Event" value={event?.title ?? null} />
                <Fact name="Tags" value={tags || null} />
            </dl>
            {task.description && (
                <p className="text-sm whitespace-pre-line">
                    {task.description}
                </p>
            )}
        </div>
    );
}

function EditTaskDialog({
    task,
    events,
    members,
    lifeAreas,
    goals,
    projects,
    statuses,
    priorities,
}: { task: Task } & TaskChoices) {
    return (
        <FormDialog
            title="Edit task"
            className="sm:max-w-2xl"
            trigger={
                <Button variant="outline" size="sm">
                    <Pencil aria-hidden />
                    Edit
                </Button>
            }
        >
            {(close) => (
                <Form
                    key={`${task.id}-${task.status}`}
                    {...TaskController.update.form(task.id)}
                    options={{ preserveScroll: true }}
                    onSuccess={close}
                    className="space-y-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-4 sm:grid-cols-2">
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
                            </div>
                            <DialogFooter>
                                <Button disabled={processing}>Save</Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            )}
        </FormDialog>
    );
}

function BlockTimeDialog({
    task,
    calendars,
}: {
    task: Task;
    calendars: Props['calendars'];
}) {
    return (
        <FormDialog
            title="Block time"
            description="Adds an event for this task to one of your calendars."
            trigger={
                <Button variant="outline" size="sm">
                    <CalendarPlus aria-hidden />
                    Block time
                </Button>
            }
        >
            {(close) => (
                <Form
                    {...TimeBlockController.store.form(task.id)}
                    options={{ preserveScroll: true }}
                    onSuccess={close}
                    className="space-y-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-3 sm:grid-cols-2">
                                <SelectField
                                    label="Calendar"
                                    id="block-calendar"
                                    name="calendar_id"
                                    options={calendars.map((calendar) => ({
                                        value: calendar.id,
                                        label: calendar.name,
                                    }))}
                                    error={errors.calendar_id}
                                />
                                <TextField
                                    label="Date"
                                    id="block-date"
                                    name="date"
                                    type="date"
                                    required
                                    defaultValue={task.scheduled_on ?? ''}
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
                            </div>
                            <DialogFooter>
                                <Button disabled={processing}>
                                    Add to calendar
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            )}
        </FormDialog>
    );
}

TaskShow.layout = { breadcrumbs: [{ title: 'Tasks', href: index() }] };
