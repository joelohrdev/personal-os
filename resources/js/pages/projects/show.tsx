import { Form, Head, Link } from '@inertiajs/react';
import { Pencil, Plus } from 'lucide-react';
import ProjectController from '@/actions/App/Domains/Projects/Http/Controllers/ProjectController';
import ProjectRecordController from '@/actions/App/Domains/Projects/Http/Controllers/ProjectRecordController';
import TaskController from '@/actions/App/Domains/Tasks/Http/Controllers/TaskController';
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
import { ProjectProgress } from '@/features/projects/project-progress';
import { TaskRow } from '@/features/tasks/task-row';
import { formatDate, label } from '@/lib/format';
import { show as showGoal } from '@/routes/goals';
import { destroy, index } from '@/routes/projects';
import {
    destroy as destroyMilestone,
    update as updateMilestone,
} from '@/routes/projects/milestones';
import { destroy as destroyResource } from '@/routes/projects/resources';
import type {
    Project,
    ProjectHistoryEntry,
    ProjectMilestone,
    ProjectResource,
    Task,
} from '@/types';
import { patchItem, saveInBackground } from '@/hooks/use-instant';

type Props = {
    project: Project;
    milestones: ProjectMilestone[];
    tasks: Task[];
    resources: ProjectResource[];
    history: ProjectHistoryEntry[];
    statuses: string[];
    lifeAreas: { id: number; name: string }[];
    goals: { id: number; title: string }[];
    today: string;
    canManage: boolean;
    canManageTasks: boolean;
};

export default function ProjectShow({
    project,
    milestones,
    tasks,
    resources,
    history,
    statuses,
    lifeAreas,
    goals,
    today,
    canManage,
    canManageTasks,
}: Props) {
    return (
        <>
            <Head title={project.title} />
            <Page
                title={project.title}
                description={project.objective ?? undefined}
                actions={
                    canManage && (
                        <div className="flex gap-2">
                            <DeleteButton
                                href={destroy(project.id)}
                                title={`Delete ${project.title}?`}
                                description="Milestones, resources and history are deleted. Its tasks are kept."
                            />
                            <EditProjectDialog
                                project={project}
                                statuses={statuses}
                                lifeAreas={lifeAreas}
                                goals={goals}
                            />
                        </div>
                    )
                }
            >
                <div className="flex flex-wrap items-center gap-3">
                    <Badge variant="secondary">
                        {project.status === 'idea'
                            ? 'Parking lot'
                            : label(project.status)}
                    </Badge>
                    <ProjectProgress
                        milestones={project.milestones}
                        tasks={project.tasks}
                    />
                    {project.goal && (
                        <span className="text-sm">
                            Toward{' '}
                            <Link
                                href={showGoal(project.goal.id)}
                                className="underline"
                            >
                                {project.goal.title}
                            </Link>
                        </span>
                    )}
                </div>
                <p className="text-sm">
                    <span className="font-medium">Next action: </span>
                    {project.next_action ? (
                        project.next_action.title
                    ) : (
                        <span className="text-muted-foreground">
                            none yet. Add a task below.
                        </span>
                    )}
                </p>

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
                    {canManage && <AddMilestoneDialog project={project} />}
                </Section>

                <Section title="Tasks">
                    {tasks.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No tasks yet.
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
                    {canManageTasks && (
                        <Form
                            {...TaskController.store.form()}
                            options={{ preserveScroll: true }}
                            resetOnSuccess
                            className="flex flex-wrap items-end gap-2"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <input
                                        type="hidden"
                                        name="project_id"
                                        value={project.id}
                                    />
                                    <input
                                        type="hidden"
                                        name="status"
                                        value="next"
                                    />
                                    <TextField
                                        label="New task"
                                        id="project-task-title"
                                        name="title"
                                        required
                                        error={errors.title}
                                        wrapperClassName="flex-1"
                                    />
                                    <TextField
                                        label="Due"
                                        id="project-task-due"
                                        name="due_on"
                                        type="date"
                                        error={errors.due_on}
                                    />
                                    <Button
                                        disabled={processing}
                                        variant="outline"
                                    >
                                        Add task
                                    </Button>
                                </>
                            )}
                        </Form>
                    )}
                </Section>

                <Section title="Resources">
                    {resources.length === 0 && (
                        <p className="text-sm text-muted-foreground">
                            No links or references yet.
                        </p>
                    )}
                    <ul className="space-y-1 text-sm">
                        {resources.map((resource) => (
                            <li
                                key={resource.id}
                                className="flex items-center gap-2"
                            >
                                {resource.url ? (
                                    <a
                                        href={resource.url}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="underline"
                                    >
                                        {resource.title}
                                    </a>
                                ) : (
                                    <span>{resource.title}</span>
                                )}
                                {resource.notes && (
                                    <span className="text-muted-foreground">
                                        · {resource.notes}
                                    </span>
                                )}
                                {canManage && (
                                    <DeleteButton
                                        href={destroyResource(resource.id)}
                                        title={`Remove ${resource.title}?`}
                                        description="The resource is removed from this project."
                                    />
                                )}
                            </li>
                        ))}
                    </ul>
                    {canManage && <AddResourceDialog project={project} />}
                </Section>

                {project.notes && (
                    <Section title="Notes">
                        <p className="text-sm whitespace-pre-line">
                            {project.notes}
                        </p>
                    </Section>
                )}

                <Section title="History">
                    {history.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            Nothing yet.
                        </p>
                    ) : (
                        <ol className="space-y-1 text-sm">
                            {history.map((entry) => (
                                <li key={entry.key}>
                                    <span className="text-muted-foreground">
                                        {new Date(entry.at).toLocaleString()}
                                    </span>{' '}
                                    {entry.description}
                                    {entry.user && (
                                        <span className="text-muted-foreground">
                                            {' '}
                                            · {entry.user}
                                        </span>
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

function AddMilestoneDialog({ project }: { project: Project }) {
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
                    {...ProjectRecordController.storeMilestone.form(project.id)}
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

function AddResourceDialog({ project }: { project: Project }) {
    return (
        <FormDialog
            title="Add a resource"
            description="A link or reference to keep with this project."
            trigger={
                <Button variant="outline" size="sm">
                    <Plus aria-hidden />
                    Add resource
                </Button>
            }
        >
            {(close) => (
                <Form
                    {...ProjectRecordController.storeResource.form(project.id)}
                    options={{ preserveScroll: true }}
                    resetOnSuccess
                    onSuccess={close}
                    className="space-y-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-3">
                                <TextField
                                    label="Title"
                                    id="resource-title"
                                    name="title"
                                    required
                                    error={errors.title}
                                />
                                <TextField
                                    label="Link"
                                    id="resource-url"
                                    name="url"
                                    type="url"
                                    error={errors.url}
                                />
                                <TextField
                                    label="Note"
                                    id="resource-notes"
                                    name="notes"
                                    error={errors.notes}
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

function EditProjectDialog({
    project,
    statuses,
    lifeAreas,
    goals,
}: {
    project: Project;
    statuses: string[];
    lifeAreas: { id: number; name: string }[];
    goals: { id: number; title: string }[];
}) {
    return (
        <FormDialog
            title={`Edit ${project.title}`}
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
                    key={project.id}
                    {...ProjectController.update.form(project.id)}
                    options={{ preserveScroll: true }}
                    onSuccess={close}
                    className="space-y-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <TextField
                                    label="Title"
                                    id="project-title"
                                    name="title"
                                    required
                                    defaultValue={project.title}
                                    error={errors.title}
                                />
                                <SelectField
                                    label="Status"
                                    id="project-status"
                                    name="status"
                                    defaultValue={project.status}
                                    options={statuses.map((value) => ({
                                        value,
                                        label:
                                            value === 'idea'
                                                ? 'Parking lot'
                                                : label(value),
                                    }))}
                                    error={errors.status}
                                />
                                <SelectField
                                    label="Life area"
                                    id="project-life-area"
                                    name="life_area_id"
                                    placeholder="None"
                                    defaultValue={project.life_area_id ?? ''}
                                    options={lifeAreas.map((area) => ({
                                        value: area.id,
                                        label: area.name,
                                    }))}
                                    error={errors.life_area_id}
                                />
                                <SelectField
                                    label="Goal"
                                    id="project-goal"
                                    name="goal_id"
                                    placeholder="No goal"
                                    defaultValue={project.goal_id ?? ''}
                                    options={goals.map((goal) => ({
                                        value: goal.id,
                                        label: goal.title,
                                    }))}
                                    error={errors.goal_id}
                                />
                                <TextField
                                    label="Target date"
                                    id="project-target-on"
                                    name="target_on"
                                    type="date"
                                    defaultValue={project.target_on ?? ''}
                                    error={errors.target_on}
                                />
                                <TextareaField
                                    label="Objective"
                                    id="project-objective"
                                    name="objective"
                                    defaultValue={project.objective ?? ''}
                                    error={errors.objective}
                                    wrapperClassName="sm:col-span-2"
                                />
                                <TextareaField
                                    label="Notes"
                                    id="project-notes"
                                    name="notes"
                                    rows={6}
                                    defaultValue={project.notes ?? ''}
                                    error={errors.notes}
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

ProjectShow.layout = { breadcrumbs: [{ title: 'Projects', href: index() }] };
