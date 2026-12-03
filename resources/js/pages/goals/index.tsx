import { Form, Head, Link, router } from '@inertiajs/react';
import GoalController from '@/actions/App/Domains/Goals/Http/Controllers/GoalController';
import { EmptyState, Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { GoalFields } from '@/features/goals/goal-fields';
import { ProgressBar } from '@/features/goals/progress-bar';
import { formatDate, label } from '@/lib/format';
import { index, show } from '@/routes/goals';
import { index as lifeAreasIndex } from '@/routes/life-areas';
import type { GoalFormOptions, GoalSummary } from '@/types';

type Props = GoalFormOptions & {
    goals: GoalSummary[];
    filters: { area: number | null; closed: boolean };
    canManage: boolean;
};

function GoalTree({
    goals,
    parentId,
    depth,
    levels,
}: {
    goals: GoalSummary[];
    parentId: number | null;
    depth: number;
    levels: GoalFormOptions['levels'];
}) {
    const ids = new Set(goals.map((goal) => goal.id));
    const level = goals.filter((goal) =>
        parentId === null
            ? goal.parent_id === null || !ids.has(goal.parent_id)
            : goal.parent_id === parentId,
    );

    if (level.length === 0) {
        return null;
    }

    return (
        <ul
            className={
                depth === 0 ? 'divide-y rounded-lg border' : 'border-l pl-4'
            }
        >
            {level.map((goal) => (
                <li key={goal.id} className={depth === 0 ? 'p-3' : 'pt-2'}>
                    <div className="flex flex-wrap items-center gap-x-3 gap-y-1">
                        <Link
                            href={show(goal.id)}
                            className="font-medium underline-offset-4 hover:underline"
                        >
                            {goal.title}
                        </Link>
                        <span className="text-xs text-muted-foreground">
                            {
                                levels.find(
                                    (option) => option.value === goal.level,
                                )?.label
                            }
                            {goal.status !== 'active' &&
                                ` · ${label(goal.status)}`}
                            {goal.due_on &&
                                ` · due ${formatDate(goal.due_on, { year: 'numeric', month: 'short', day: 'numeric' })}`}
                        </span>
                        <span className="ml-auto">
                            <ProgressBar
                                percent={goal.percent}
                                label={`${goal.title} progress`}
                            />
                        </span>
                    </div>
                    <GoalTree
                        goals={goals}
                        parentId={goal.id}
                        depth={depth + 1}
                        levels={levels}
                    />
                </li>
            ))}
        </ul>
    );
}

export default function GoalsIndex({
    goals,
    filters,
    canManage,
    ...options
}: Props) {
    const filter = (changes: Partial<Props['filters']>) =>
        router.get(
            index.url({
                query: {
                    area:
                        changes.area === undefined
                            ? filters.area
                            : changes.area,
                    closed: (changes.closed ?? filters.closed) ? 1 : undefined,
                },
            }),
            {},
            { preserveState: true, preserveScroll: true },
        );

    return (
        <>
            <Head title="Goals" />
            <Page
                title="Goals"
                description="Life vision, annual goals and 90-day objectives, by life area."
                actions={
                    <Button asChild variant="ghost">
                        <Link href={lifeAreasIndex()}>Life areas</Link>
                    </Button>
                }
            >
                <div className="flex flex-wrap items-center gap-2">
                    <Button
                        size="sm"
                        variant={filters.area === null ? 'secondary' : 'ghost'}
                        onClick={() => filter({ area: null })}
                    >
                        All areas
                    </Button>
                    {options.lifeAreas.map((area) => (
                        <Button
                            key={area.id}
                            size="sm"
                            variant={
                                filters.area === area.id ? 'secondary' : 'ghost'
                            }
                            aria-pressed={filters.area === area.id}
                            onClick={() => filter({ area: area.id })}
                        >
                            <span
                                aria-hidden
                                className="size-2 rounded-full"
                                style={{ backgroundColor: area.color }}
                            />
                            {area.name}
                        </Button>
                    ))}
                    <span className="ml-auto flex items-center gap-2">
                        <Checkbox
                            id="show-closed"
                            checked={filters.closed}
                            onCheckedChange={(on) =>
                                filter({ closed: on === true })
                            }
                        />
                        <Label htmlFor="show-closed">
                            Show achieved and abandoned
                        </Label>
                    </span>
                </div>

                {goals.length === 0 ? (
                    <EmptyState>No goals here yet.</EmptyState>
                ) : (
                    <GoalTree
                        goals={goals}
                        parentId={null}
                        depth={0}
                        levels={options.levels}
                    />
                )}

                {canManage && (
                    <Section title="Add a goal">
                        <Form
                            {...GoalController.store.form()}
                            className="space-y-4"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <GoalFields {...options} errors={errors} />
                                    <Button disabled={processing}>
                                        Add goal
                                    </Button>
                                </>
                            )}
                        </Form>
                    </Section>
                )}
            </Page>
        </>
    );
}

GoalsIndex.layout = { breadcrumbs: [{ title: 'Goals', href: index() }] };
