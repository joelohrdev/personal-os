import { Form, Head, Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { useState } from 'react';
import WeeklyReviewController from '@/actions/App/Domains/Reviews/Http/Controllers/WeeklyReviewController';
import { TextareaField } from '@/components/form-fields';
import InputError from '@/components/input-error';
import { Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { EntryList } from '@/features/calendar/entries';
import { UpcomingDates } from '@/features/family/upcoming-dates';
import { TaskRow } from '@/features/tasks/task-row';
import { formatDate } from '@/lib/format';
import { index as inbox } from '@/routes/inbox';
import { show as showMaintenance } from '@/routes/maintenance';
import { show as showProject } from '@/routes/projects';
import { index, weekly } from '@/routes/reviews';
import { edit as weeklyEdit } from '@/routes/reviews/weekly';
import { show as showTask } from '@/routes/tasks';
import type { Task, WeeklyReview, WeeklySummary } from '@/types';

type Props = {
    week: string;
    today: string;
    previousWeek: string;
    nextWeek: string;
    questions: { key: string; label: string }[];
    review: WeeklyReview | null;
    summary: WeeklySummary;
    isSnapshot: boolean;
    priorityLimit: number;
    taskChoices: Pick<Task, 'id' | 'title' | 'scheduled_on'>[];
    canManageTasks: boolean;
};

const range = (from: string, to: string) =>
    `${formatDate(from)} – ${formatDate(to)}`;

function Stat({ value, label }: { value: string | number; label: string }) {
    return (
        <div className="rounded-lg border p-3">
            <p className="text-xl font-semibold">{value}</p>
            <p className="text-xs text-muted-foreground">{label}</p>
        </div>
    );
}

function TaskList({
    tasks,
    today,
    canManage,
    empty,
}: {
    tasks: Task[];
    today: string;
    canManage: boolean;
    empty: string;
}) {
    if (tasks.length === 0) {
        return <p className="text-sm text-muted-foreground">{empty}</p>;
    }

    return (
        <ul className="divide-y rounded-lg border">
            {tasks.map((task) => (
                <TaskRow
                    key={task.id}
                    task={task}
                    today={today}
                    canManage={canManage}
                />
            ))}
        </ul>
    );
}

export default function WeeklyReviewPage({
    week,
    today,
    previousWeek,
    nextWeek,
    questions,
    review,
    summary,
    isSnapshot,
    priorityLimit,
    taskChoices,
    canManageTasks,
}: Props) {
    const { period, tasks, reviews } = summary;
    /** Snapshots saved before projects existed have none. */
    const activeProjects = summary.projects ?? [];
    const completed = review?.status === 'completed';
    const [rows, setRows] = useState(
        Math.max(1, review?.priorities.length ?? 0),
    );
    const scheduled = Object.fromEntries(
        taskChoices.map((task) => [task.id, task.scheduled_on]),
    );

    return (
        <>
            <Head title="Weekly review" />
            <Page
                title="Weekly review"
                description={`Looking back at ${range(period.from, period.to)} and ahead to ${range(period.next_from, period.next_to)}. Private to you.`}
                actions={
                    <div className="flex gap-1">
                        <Button asChild variant="ghost" size="icon">
                            <Link
                                href={weeklyEdit(previousWeek)}
                                aria-label="Previous week"
                            >
                                <ChevronLeft />
                            </Link>
                        </Button>
                        <Button asChild variant="ghost">
                            <Link href={weekly()}>This week</Link>
                        </Button>
                        <Button asChild variant="ghost" size="icon">
                            <Link
                                href={weeklyEdit(nextWeek)}
                                aria-label="Next week"
                            >
                                <ChevronRight />
                            </Link>
                        </Button>
                    </div>
                }
            >
                {isSnapshot && review?.summary_saved_at && (
                    <p className="text-sm text-muted-foreground">
                        Showing the summary as it was saved on{' '}
                        {new Date(review.summary_saved_at).toLocaleString()}.
                    </p>
                )}

                <Section title="The week in numbers">
                    {period.tracked_days === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No data: this week is before you started using
                            Personal OS.
                        </p>
                    ) : (
                        <>
                            <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                                <Stat
                                    value={tasks.completed}
                                    label="Tasks completed"
                                />
                                <Stat value={tasks.added} label="Tasks added" />
                                <Stat
                                    value={
                                        summary.priorities.set === 0
                                            ? '—'
                                            : `${summary.priorities.completed}/${summary.priorities.set}`
                                    }
                                    label={
                                        summary.priorities.set === 0
                                            ? 'No priorities set'
                                            : 'Priorities done'
                                    }
                                />
                                <Stat
                                    value={`${reviews.morning + reviews.evening}`}
                                    label="Daily reviews completed"
                                />
                                <Stat
                                    value={reviews.mood ?? '—'}
                                    label={
                                        reviews.mood === null
                                            ? 'Mood: no data'
                                            : 'Average mood (1–5)'
                                    }
                                />
                                <Stat
                                    value={reviews.energy ?? '—'}
                                    label={
                                        reviews.energy === null
                                            ? 'Energy: no data'
                                            : 'Average energy (1–5)'
                                    }
                                />
                                <Stat
                                    value={summary.inbox.captured}
                                    label="Captured to inbox"
                                />
                                <Stat
                                    value={summary.calendar.past.length}
                                    label="Events"
                                />
                            </div>
                            {period.tracked_days < 7 && (
                                <p className="text-xs text-muted-foreground">
                                    Only {period.tracked_days} of 7 days have
                                    data.
                                </p>
                            )}
                        </>
                    )}
                </Section>

                <Section title="1. Clear the inbox">
                    <p className="text-sm">
                        {summary.inbox.unprocessed === 0 ? (
                            'Inbox is empty.'
                        ) : (
                            <>
                                {summary.inbox.unprocessed} items waiting.{' '}
                                <Link href={inbox()} className="underline">
                                    Process the inbox
                                </Link>
                            </>
                        )}
                    </p>
                </Section>

                <Section title="2. Overdue and waiting">
                    <TaskList
                        tasks={tasks.overdue}
                        today={today}
                        canManage={canManageTasks}
                        empty="Nothing overdue."
                    />
                    <TaskList
                        tasks={tasks.waiting}
                        today={today}
                        canManage={canManageTasks}
                        empty="Nothing waiting on others."
                    />
                </Section>

                <Section title="3. Look back">
                    {tasks.completed_list.length > 0 && (
                        <ul className="text-sm">
                            {tasks.completed_list.map((task) => (
                                <li key={`${task.id}-${task.date}`}>
                                    <span className="text-muted-foreground">
                                        {formatDate(task.date, {
                                            weekday: 'short',
                                        })}
                                    </span>{' '}
                                    <Link
                                        href={showTask(task.id)}
                                        className="underline"
                                    >
                                        {task.title}
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                    {summary.calendar.past.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No events this week.
                        </p>
                    ) : (
                        <EntryList
                            entries={summary.calendar.past}
                            day={period.from}
                        />
                    )}
                </Section>

                <Section title="4. Look ahead">
                    {summary.calendar.upcoming.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            Nothing on the calendar next week.
                        </p>
                    ) : (
                        <EntryList
                            entries={summary.calendar.upcoming}
                            day={period.next_from}
                        />
                    )}
                    <TaskList
                        tasks={tasks.next_week}
                        today={today}
                        canManage={canManageTasks}
                        empty="No tasks due or scheduled next week."
                    />
                </Section>

                {(summary.habits ?? []).length > 0 && (
                    <Section title="Habits">
                        <ul className="space-y-1 text-sm">
                            {(summary.habits ?? []).map((habit) => (
                                <li key={habit.id}>
                                    {habit.name}{' '}
                                    <span className="text-muted-foreground">
                                        {habit.done} of {habit.expected}{' '}
                                        {habit.expected === 1
                                            ? 'time'
                                            : 'times'}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </Section>
                )}

                <Section title="Active projects">
                    {activeProjects.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No active projects.
                        </p>
                    ) : (
                        <ul className="space-y-1 text-sm">
                            {activeProjects.map((project) => (
                                <li key={project.id}>
                                    <Link
                                        href={showProject(project.id)}
                                        className="underline"
                                    >
                                        {project.title}
                                    </Link>{' '}
                                    <span
                                        className={
                                            project.next_action
                                                ? 'text-muted-foreground'
                                                : 'text-amber-700 dark:text-amber-400'
                                        }
                                    >
                                        {project.next_action
                                            ? `Next: ${project.next_action}`
                                            : 'No next action'}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    )}
                </Section>

                <Section title="5. Family and home">
                    <UpcomingDates dates={summary.family.dates} />
                    {summary.maintenance.length > 0 && (
                        <ul className="text-sm">
                            {summary.maintenance.map((item) => (
                                <li key={item.id}>
                                    <Link
                                        href={showMaintenance(item.id)}
                                        className="underline"
                                    >
                                        {item.title}
                                    </Link>{' '}
                                    {item.due_on && (
                                        <span className="text-muted-foreground">
                                            due {formatDate(item.due_on)}
                                        </span>
                                    )}
                                </li>
                            ))}
                        </ul>
                    )}
                </Section>

                <Form
                    key={`${week}-${review?.status}`}
                    {...WeeklyReviewController.update.form(week)}
                    options={{ preserveScroll: true }}
                    className="space-y-6"
                >
                    {({ errors, processing }) => (
                        <>
                            <Section title="6. Priorities for next week">
                                <p className="text-sm text-muted-foreground">
                                    Up to {priorityLimit}. Give one a day to
                                    schedule it.
                                </p>
                                {Array.from({ length: rows }, (_, position) => {
                                    const chosen = review?.priorities[position];

                                    return (
                                        <div
                                            key={position}
                                            className="flex flex-wrap gap-2"
                                        >
                                            <select
                                                id={`weekly-priority-${position}`}
                                                aria-label={`Priority ${position + 1}`}
                                                name={`priorities[${position}][task_id]`}
                                                defaultValue={chosen ?? ''}
                                                className="h-9 min-w-0 flex-1 rounded-md border bg-transparent px-2 text-sm"
                                            >
                                                <option value="">
                                                    Choose a task…
                                                </option>
                                                {taskChoices.map((task) => (
                                                    <option
                                                        key={task.id}
                                                        value={task.id}
                                                    >
                                                        {task.title}
                                                    </option>
                                                ))}
                                            </select>
                                            {canManageTasks && (
                                                <Input
                                                    type="date"
                                                    aria-label={`Schedule priority ${position + 1}`}
                                                    name={`priorities[${position}][scheduled_on]`}
                                                    min={period.next_from}
                                                    defaultValue={
                                                        chosen
                                                            ? (scheduled[
                                                                  chosen
                                                              ] ?? '')
                                                            : ''
                                                    }
                                                    className="w-40"
                                                />
                                            )}
                                            <InputError
                                                message={
                                                    errors[
                                                        `priorities.${position}.task_id`
                                                    ]
                                                }
                                            />
                                        </div>
                                    );
                                })}
                                {rows < priorityLimit && (
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        onClick={() => setRows(rows + 1)}
                                    >
                                        Add another
                                    </Button>
                                )}
                                <InputError message={errors.priorities} />
                            </Section>

                            <Section title="7. Reflect">
                                {questions.map((question) => (
                                    <TextareaField
                                        key={question.key}
                                        label={question.label}
                                        id={`weekly-${question.key}`}
                                        name={`answers[${question.key}]`}
                                        maxLength={5000}
                                        defaultValue={
                                            review?.answers[question.key] ?? ''
                                        }
                                        error={
                                            errors[`answers.${question.key}`]
                                        }
                                    />
                                ))}
                                <div className="flex items-center gap-2">
                                    <input
                                        type="hidden"
                                        name="save_snapshot"
                                        value="0"
                                    />
                                    <Checkbox
                                        id="save-snapshot"
                                        name="save_snapshot"
                                        value="1"
                                    />
                                    <Label htmlFor="save-snapshot">
                                        Save a snapshot of this summary
                                    </Label>
                                </div>
                            </Section>

                            <div className="flex flex-wrap gap-2">
                                <Button
                                    name="status"
                                    value="completed"
                                    disabled={processing}
                                >
                                    {completed ? 'Save' : 'Complete review'}
                                </Button>
                                <Button
                                    name="status"
                                    value="draft"
                                    variant="secondary"
                                    disabled={processing}
                                >
                                    {completed
                                        ? 'Reopen as draft'
                                        : 'Save draft'}
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </Page>
        </>
    );
}

WeeklyReviewPage.layout = {
    breadcrumbs: [
        { title: 'Reviews', href: index() },
        { title: 'Weekly review', href: weekly() },
    ],
};
