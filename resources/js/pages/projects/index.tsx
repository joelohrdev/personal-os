import { Form, Head, Link, router } from '@inertiajs/react';
import ProjectController from '@/actions/App/Domains/Projects/Http/Controllers/ProjectController';
import { TextField, TextareaField } from '@/components/form-fields';
import { EmptyState, Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { ProjectProgress } from '@/features/projects/project-progress';
import { formatDate, label } from '@/lib/format';
import { index, show, status as setStatus } from '@/routes/projects';
import type { ProjectStatus, ProjectSummary } from '@/types';

type Props = {
    view: 'list' | 'board';
    showArchived: boolean;
    projects: ProjectSummary[];
    statuses: ProjectStatus[];
    boardStatuses: ProjectStatus[];
    canManage: boolean;
};

function ProjectCard({
    project,
    statuses,
    canManage,
}: {
    project: ProjectSummary;
    statuses: ProjectStatus[];
    canManage: boolean;
}) {
    return (
        <div className="space-y-1 rounded-lg border p-3">
            <div className="flex items-start gap-2">
                {project.life_area && (
                    <span
                        aria-hidden
                        className="mt-1.5 size-2 shrink-0 rounded-full"
                        style={{ backgroundColor: project.life_area.color }}
                    />
                )}
                <Link
                    href={show(project.id)}
                    className="flex-1 font-medium underline-offset-4 hover:underline"
                >
                    {project.title}
                </Link>
                {canManage && (
                    <select
                        aria-label={`Status of ${project.title}`}
                        value={project.status}
                        className="rounded-md border bg-transparent px-1 py-0.5 text-xs"
                        onChange={(event) =>
                            router.patch(
                                setStatus.url(project.id),
                                { status: event.target.value },
                                { preserveScroll: true },
                            )
                        }
                    >
                        {statuses.map((value) => (
                            <option key={value} value={value}>
                                {value === 'idea'
                                    ? 'Parking lot'
                                    : label(value)}
                            </option>
                        ))}
                    </select>
                )}
            </div>
            {project.objective && (
                <p className="line-clamp-2 text-sm text-muted-foreground">
                    {project.objective}
                </p>
            )}
            <ProjectProgress
                milestones={project.milestones}
                tasks={project.tasks}
            />
            <p className="text-xs">
                {project.next_action ? (
                    <>Next: {project.next_action.title}</>
                ) : (
                    project.status === 'active' && (
                        <span className="text-amber-700 dark:text-amber-400">
                            No next action
                        </span>
                    )
                )}
                {project.target_on && (
                    <span className="text-muted-foreground">
                        {' '}
                        · target{' '}
                        {formatDate(project.target_on, {
                            year: 'numeric',
                            month: 'short',
                            day: 'numeric',
                        })}
                    </span>
                )}
            </p>
        </div>
    );
}

export default function ProjectsIndex({
    view,
    showArchived,
    projects,
    statuses,
    boardStatuses,
    canManage,
}: Props) {
    const ideas = projects.filter((project) => project.status === 'idea');
    const committed = projects.filter((project) => project.status !== 'idea');
    const visit = (changes: { view?: string; archived?: boolean }) =>
        router.get(
            index.url({
                query: {
                    view:
                        (changes.view ?? view) === 'board'
                            ? 'board'
                            : undefined,
                    archived:
                        (changes.archived ?? showArchived) ? 1 : undefined,
                },
            }),
            {},
            { preserveScroll: true },
        );

    return (
        <>
            <Head title="Projects" />
            <Page
                title="Projects"
                description="Outcomes that take more than one step. Ideas wait in the parking lot until you commit."
                actions={
                    <div className="flex gap-1" role="group" aria-label="View">
                        {(['list', 'board'] as const).map((value) => (
                            <Button
                                key={value}
                                size="sm"
                                variant={view === value ? 'secondary' : 'ghost'}
                                aria-pressed={view === value}
                                onClick={() => visit({ view: value })}
                            >
                                {label(value)}
                            </Button>
                        ))}
                    </div>
                }
            >
                {committed.length === 0 ? (
                    <EmptyState>No projects yet.</EmptyState>
                ) : view === 'board' ? (
                    <div className="grid gap-3 md:grid-cols-4">
                        {boardStatuses.map((column) => (
                            <section
                                key={column}
                                aria-label={label(column)}
                                className="space-y-2 rounded-lg bg-muted/40 p-2"
                            >
                                <h2 className="text-sm font-medium">
                                    {label(column)}
                                </h2>
                                {committed
                                    .filter(
                                        (project) => project.status === column,
                                    )
                                    .map((project) => (
                                        <ProjectCard
                                            key={project.id}
                                            project={project}
                                            statuses={statuses}
                                            canManage={canManage}
                                        />
                                    ))}
                            </section>
                        ))}
                    </div>
                ) : (
                    statuses
                        .filter((value) => value !== 'idea')
                        .map((value) => {
                            const group = committed.filter(
                                (project) => project.status === value,
                            );

                            return (
                                group.length > 0 && (
                                    <Section key={value} title={label(value)}>
                                        <div className="grid gap-2">
                                            {group.map((project) => (
                                                <ProjectCard
                                                    key={project.id}
                                                    project={project}
                                                    statuses={statuses}
                                                    canManage={canManage}
                                                />
                                            ))}
                                        </div>
                                    </Section>
                                )
                            );
                        })
                )}

                <div className="flex items-center gap-2">
                    <Checkbox
                        id="show-archived"
                        checked={showArchived}
                        onCheckedChange={(on) =>
                            visit({ archived: on === true })
                        }
                    />
                    <Label htmlFor="show-archived">Show archived</Label>
                </div>

                <Section title="Parking lot">
                    {ideas.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            Nothing parked. Capture ideas here without
                            committing to them.
                        </p>
                    ) : (
                        <div className="grid gap-2 sm:grid-cols-2">
                            {ideas.map((project) => (
                                <ProjectCard
                                    key={project.id}
                                    project={project}
                                    statuses={statuses}
                                    canManage={canManage}
                                />
                            ))}
                        </div>
                    )}
                    {canManage && (
                        <Form
                            {...ProjectController.store.form()}
                            resetOnSuccess
                            options={{ preserveScroll: true }}
                            className="flex items-end gap-2"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <input
                                        type="hidden"
                                        name="status"
                                        value="idea"
                                    />
                                    <TextField
                                        label="Park an idea"
                                        id="idea-title"
                                        name="title"
                                        required
                                        error={errors.title}
                                        wrapperClassName="flex-1"
                                    />
                                    <Button
                                        variant="outline"
                                        disabled={processing}
                                    >
                                        Park
                                    </Button>
                                </>
                            )}
                        </Form>
                    )}
                </Section>

                {canManage && (
                    <Section title="Start a project">
                        <Form
                            {...ProjectController.store.form()}
                            className="grid gap-3 sm:grid-cols-2"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <input
                                        type="hidden"
                                        name="status"
                                        value="planned"
                                    />
                                    <TextField
                                        label="Title"
                                        id="project-title"
                                        name="title"
                                        required
                                        error={errors.title}
                                    />
                                    <TextField
                                        label="Target date"
                                        id="project-target"
                                        name="target_on"
                                        type="date"
                                        error={errors.target_on}
                                    />
                                    <TextareaField
                                        label="Objective"
                                        id="project-objective"
                                        name="objective"
                                        placeholder="What does done look like?"
                                        error={errors.objective}
                                        wrapperClassName="sm:col-span-2"
                                    />
                                    <div>
                                        <Button disabled={processing}>
                                            Add project
                                        </Button>
                                    </div>
                                </>
                            )}
                        </Form>
                    </Section>
                )}
            </Page>
        </>
    );
}

ProjectsIndex.layout = { breadcrumbs: [{ title: 'Projects', href: index() }] };
