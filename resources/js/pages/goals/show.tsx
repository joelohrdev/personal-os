import { Form, Head, Link } from '@inertiajs/react';
import { Pencil, Plus, TrendingUp } from 'lucide-react';
import GoalController from '@/actions/App/Domains/Goals/Http/Controllers/GoalController';
import GoalRecordController from '@/actions/App/Domains/Goals/Http/Controllers/GoalRecordController';
import { DeleteButton } from '@/components/delete-button';
import { FormDialog } from '@/components/form-dialog';
import {
    SelectField,
    TextareaField,
    TextField,
} from '@/components/form-fields';
import { Page, Section } from '@/components/page';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { DialogFooter } from '@/components/ui/dialog';
import { GoalFields } from '@/features/goals/goal-fields';
import { ProgressBar } from '@/features/goals/progress-bar';
import { TaskRow } from '@/features/tasks/task-row';
import { formatDate, label, options } from '@/lib/format';
import { destroy, index, show } from '@/routes/goals';
import { show as showHabit } from '@/routes/habits';
import { show as showProject } from '@/routes/projects';
import {
    destroy as destroyMilestone,
    update as updateMilestone,
} from '@/routes/goals/milestones';
import type {
    Goal,
    GoalFormOptions,
    GoalMilestone,
    GoalSummary,
    GoalUpdate,
    Task,
} from '@/types';
import { patchItem, saveInBackground } from '@/hooks/use-instant';

type Props = GoalFormOptions & {
    goal: Goal;
    children: GoalSummary[];
    projects: { id: number; title: string; status: string }[];
    habits: { id: number; name: string; archived_at: string | null }[];
    milestones: GoalMilestone[];
    updates: GoalUpdate[];
    tasks: Task[];
    modes: { value: string; description: string }[];
    canManage: boolean;
    canManageTasks: boolean;
};

const today = new Date().toISOString().slice(0, 10);

export default function GoalShow({
    goal,
    children,
    projects,
    habits,
    milestones,
    updates,
    tasks,
    modes,
    canManage,
    canManageTasks,
    ...formOptions
}: Props) {
    const level = formOptions.levels.find(
        (option) => option.value === goal.level,
    );

    return (
        <>
            <Head title={goal.title} />
            <Page
                title={goal.title}
                description={[
                    level?.label,
                    goal.life_area?.name,
                    goal.parent && `part of ${goal.parent.title}`,
                ]
                    .filter(Boolean)
                    .join(' · ')}
                actions={
                    canManage && (
                        <div className="flex gap-2">
                            <DeleteButton
                                href={destroy(goal.id)}
                                title={`Delete ${goal.title}?`}
                                description="Its milestones and history are deleted. Goals and tasks under it are kept."
                            />
                            <EditGoalDialog
                                goal={goal}
                                formOptions={formOptions}
                            />
                            <RecordUpdateDialog
                                goal={goal}
                                statuses={formOptions.statuses}
                            />
                        </div>
                    )
                }
            >
                {goal.description && (
                    <p className="max-w-prose text-sm whitespace-pre-line">
                        {goal.description}
                    </p>
                )}
                <Section title="Progress">
                    <div className="flex flex-wrap items-center gap-3">
                        <ProgressBar percent={goal.percent} />
                        <Badge variant="secondary">{label(goal.status)}</Badge>
                        {goal.progress_mode === 'metric' &&
                            goal.target_value && (
                                <span className="text-sm text-muted-foreground">
                                    {goal.current_value ??
                                        goal.start_value ??
                                        '0'}{' '}
                                    of {goal.target_value} {goal.unit}
                                </span>
                            )}
                        {goal.due_on && (
                            <span className="text-sm text-muted-foreground">
                                Due{' '}
                                {formatDate(goal.due_on, {
                                    year: 'numeric',
                                    month: 'short',
                                    day: 'numeric',
                                })}
                            </span>
                        )}
                    </div>
                    <p className="text-xs text-muted-foreground">
                        {
                            modes.find(
                                (mode) => mode.value === goal.progress_mode,
                            )?.description
                        }
                    </p>
                </Section>

                <Section title="Milestones">
                    {milestones.length === 0 && (
                        <p className="text-sm text-muted-foreground">
                            No milestones yet.
                        </p>
                    )}
                    <ul className="space-y-1 text-sm">
                        {milestones.map((milestone) => (
                            <li
                                key={milestone.id}
                                className="flex items-center gap-2"
                            >
                                <Checkbox
                                    id={`milestone-${milestone.id}`}
                                    checked={milestone.completed_at !== null}
                                    disabled={!canManage}
                                    onCheckedChange={(on) =>
                                        saveInBackground(
                                            'patch',
                                            updateMilestone.url(milestone.id),
                                            { completed: on === true },
                                            {
                                                optimistic: patchItem(
                                                    'milestones',
                                                    milestone.id,
                                                    {
                                                        completed_at:
                                                            on === true
                                                                ? new Date().toISOString()
                                                                : null,
                                                    },
                                                ),
                                            },
                                        )
                                    }
                                />
                                <label
                                    htmlFor={`milestone-${milestone.id}`}
                                    className={
                                        milestone.completed_at
                                            ? 'line-through'
                                            : undefined
                                    }
                                >
                                    {milestone.title}
                                </label>
                                {milestone.due_on && (
                                    <span
                                        className={
                                            milestone.due_on < today &&
                                            !milestone.completed_at
                                                ? 'text-destructive'
                                                : 'text-muted-foreground'
                                        }
                                    >
                                        {formatDate(milestone.due_on)}
                                    </span>
                                )}
                                {canManage && (
                                    <DeleteButton
                                        href={destroyMilestone(milestone.id)}
                                        title={`Delete ${milestone.title}?`}
                                        description="The milestone is removed."
                                    />
                                )}
                            </li>
                        ))}
                    </ul>
                    {canManage && <AddMilestoneDialog goal={goal} />}
                </Section>

                {(children.length > 0 || goal.level !== 'quarter') && (
                    <Section
                        title={
                            goal.level === 'vision'
                                ? 'Annual goals'
                                : '90-day objectives'
                        }
                    >
                        {children.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Nothing below this goal yet. Add one from the
                                Goals page.
                            </p>
                        ) : (
                            <ul className="divide-y surface">
                                {children.map((child) => (
                                    <li
                                        key={child.id}
                                        className="flex items-center gap-3 p-3 text-sm"
                                    >
                                        <Link
                                            href={show(child.id)}
                                            className="flex-1 underline"
                                        >
                                            {child.title}
                                        </Link>
                                        <ProgressBar
                                            percent={child.percent}
                                            label={`${child.title} progress`}
                                        />
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Section>
                )}

                <Section title="Projects">
                    {projects.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            Link a project to this goal from the project’s page.
                        </p>
                    ) : (
                        <ul className="space-y-1 text-sm">
                            {projects.map((project) => (
                                <li key={project.id}>
                                    <Link
                                        href={showProject(project.id)}
                                        className="underline"
                                    >
                                        {project.title}
                                    </Link>{' '}
                                    <span className="text-muted-foreground">
                                        {label(project.status)}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                </Section>

                {habits.length > 0 && (
                    <Section title="Your habits for this goal">
                        <ul className="space-y-1 text-sm">
                            {habits.map((habit) => (
                                <li key={habit.id}>
                                    <Link
                                        href={showHabit(habit.id)}
                                        className="underline"
                                    >
                                        {habit.name}
                                    </Link>
                                    {habit.archived_at && (
                                        <span className="text-muted-foreground">
                                            {' '}
                                            · archived
                                        </span>
                                    )}
                                </li>
                            ))}
                        </ul>
                    </Section>
                )}

                <Section title="Daily actions">
                    {tasks.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            Link tasks to this goal from a task’s page.
                        </p>
                    ) : (
                        <ul className="divide-y surface">
                            {tasks.map((task) => (
                                <TaskRow
                                    key={task.id}
                                    task={task}
                                    today={today}
                                    canManage={canManageTasks}
                                />
                            ))}
                        </ul>
                    )}
                </Section>

                <Section title="History">
                    {updates.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No updates recorded yet.
                        </p>
                    ) : (
                        <ol className="space-y-2 text-sm">
                            {updates.map((update) => (
                                <li key={update.id} className="surface p-3">
                                    <p className="text-xs text-muted-foreground">
                                        {new Date(
                                            update.recorded_at,
                                        ).toLocaleString()}
                                        {update.user &&
                                            ` · ${update.user.name}`}
                                    </p>
                                    <p>
                                        {[
                                            update.value !== null &&
                                                `Value ${update.value}${goal.unit ? ` ${goal.unit}` : ''}`,
                                            update.progress !== null &&
                                                `${update.progress}%`,
                                            update.status &&
                                                `Status: ${label(update.status)}`,
                                        ]
                                            .filter(Boolean)
                                            .join(' · ')}
                                    </p>
                                    {update.note && (
                                        <p className="whitespace-pre-line">
                                            {update.note}
                                        </p>
                                    )}
                                </li>
                            ))}
                        </ol>
                    )}
                </Section>
            </Page>
        </>
    );
}

function RecordUpdateDialog({
    goal,
    statuses,
}: {
    goal: Goal;
    statuses: GoalFormOptions['statuses'];
}) {
    return (
        <FormDialog
            title="Record an update"
            description="Logs progress on this goal. Leave the status unchanged to keep it as is."
            className="sm:max-w-2xl"
            trigger={
                <Button size="sm">
                    <TrendingUp aria-hidden />
                    Record update
                </Button>
            }
        >
            {(close) => (
                <Form
                    {...GoalRecordController.storeUpdate.form(goal.id)}
                    options={{ preserveScroll: true }}
                    resetOnSuccess
                    onSuccess={close}
                    className="space-y-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-3 sm:grid-cols-3">
                                {goal.progress_mode === 'metric' && (
                                    <TextField
                                        label={`New value${goal.unit ? ` (${goal.unit})` : ''}`}
                                        id="update-value"
                                        name="value"
                                        type="number"
                                        step="any"
                                        error={errors.value}
                                    />
                                )}
                                {goal.progress_mode === 'manual' && (
                                    <TextField
                                        label="Progress (%)"
                                        id="update-progress"
                                        name="progress"
                                        type="number"
                                        min={0}
                                        max={100}
                                        error={errors.progress}
                                    />
                                )}
                                <SelectField
                                    label="Status"
                                    id="update-status"
                                    name="status"
                                    placeholder="Unchanged"
                                    options={options(statuses)}
                                    error={errors.status}
                                />
                                <TextareaField
                                    label="Note"
                                    id="update-note"
                                    name="note"
                                    error={errors.note}
                                    wrapperClassName="sm:col-span-3"
                                />
                            </div>
                            <DialogFooter>
                                <Button disabled={processing}>
                                    Record update
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            )}
        </FormDialog>
    );
}

function AddMilestoneDialog({ goal }: { goal: Goal }) {
    return (
        <FormDialog
            title="Add a milestone"
            trigger={
                <Button variant="outline" size="sm">
                    <Plus aria-hidden />
                    Add milestone
                </Button>
            }
        >
            {(close) => (
                <Form
                    {...GoalRecordController.storeMilestone.form(goal.id)}
                    options={{ preserveScroll: true }}
                    resetOnSuccess
                    onSuccess={close}
                    className="space-y-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-3 sm:grid-cols-2">
                                <TextField
                                    label="Milestone"
                                    id="milestone-title"
                                    name="title"
                                    required
                                    error={errors.title}
                                />
                                <TextField
                                    label="Due"
                                    id="milestone-due"
                                    name="due_on"
                                    type="date"
                                    error={errors.due_on}
                                />
                            </div>
                            <DialogFooter>
                                <Button disabled={processing}>Add</Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            )}
        </FormDialog>
    );
}

function EditGoalDialog({
    goal,
    formOptions,
}: {
    goal: Goal;
    formOptions: GoalFormOptions;
}) {
    return (
        <FormDialog
            title={`Edit ${goal.title}`}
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
                    key={goal.id}
                    {...GoalController.update.form(goal.id)}
                    options={{ preserveScroll: true }}
                    onSuccess={close}
                    className="space-y-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <GoalFields
                                {...formOptions}
                                goal={goal}
                                errors={errors}
                            />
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

GoalShow.layout = { breadcrumbs: [{ title: 'Goals', href: index() }] };
