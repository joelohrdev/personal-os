import { Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import type { PropsWithChildren } from 'react';
import { BarChart, Meter } from '@/features/insights/bar-chart';
import { formatDate } from '@/lib/format';
import { show as showHabit } from '@/routes/habits';
import { show as showTask } from '@/routes/tasks';
import type { InsightPoint, Insights, RatingInsight } from '@/types';

type Drill = (point: InsightPoint) => NonNullable<InertiaLinkProps['href']>;

const minutes = (total: number) =>
    total >= 60
        ? `${Math.floor(total / 60)} h ${total % 60 ? `${total % 60} min` : ''}`.trim()
        : `${total} min`;

function Card({
    title,
    figure,
    note,
    children,
}: PropsWithChildren<{ title: string; figure?: string; note?: string }>) {
    return (
        <section className="space-y-2 rounded-lg border p-4">
            <div className="flex items-baseline justify-between gap-2">
                <h2 className="text-sm font-medium">{title}</h2>
                {figure && (
                    <span className="text-lg font-semibold">{figure}</span>
                )}
            </div>
            {note && <p className="text-xs text-muted-foreground">{note}</p>}
            {children}
        </section>
    );
}

function Rating({
    title,
    rating,
    scale,
    drill,
}: {
    title: string;
    rating: RatingInsight;
    scale: string;
    drill?: Drill;
}) {
    return (
        <Card
            title={title}
            figure={rating.average === null ? '—' : `${rating.average}`}
            note={
                rating.days_with_data === 0
                    ? 'No ratings in this range.'
                    : `Average of ${rating.days_with_data} rated day${rating.days_with_data === 1 ? '' : 's'}, ${scale}.`
            }
        >
            <BarChart points={rating.series} max={5} hrefFor={drill} />
        </Card>
    );
}

/**
 * Every enabled insight, as plain facts. Shared by the insights page and the monthly review.
 */
export function InsightSections({
    insights,
    drill,
    ratingDrill,
}: {
    insights: Insights;
    drill?: Drill;
    ratingDrill?: Drill;
}) {
    const { period, life_areas: lifeAreas } = insights;

    return (
        <div className="grid gap-4 md:grid-cols-2">
            {period.tracked_days < period.days && (
                <p className="text-sm text-muted-foreground md:col-span-2">
                    You started using Personal OS partway through this range, so{' '}
                    {period.days - period.tracked_days} day
                    {period.days - period.tracked_days === 1 ? '' : 's'} have no
                    records.
                </p>
            )}
            {insights.mood && (
                <Rating
                    title="Mood"
                    rating={insights.mood}
                    scale="1 low to 5 high"
                    drill={ratingDrill}
                />
            )}
            {insights.energy && (
                <Rating
                    title="Energy"
                    rating={insights.energy}
                    scale="1 low to 5 high"
                    drill={ratingDrill}
                />
            )}
            {insights.stress && (
                <Rating
                    title="Stress"
                    rating={insights.stress}
                    scale="1 calm to 5 very stressed"
                    drill={ratingDrill}
                />
            )}
            {insights.sleep && (
                <Card
                    title="Sleep"
                    figure={
                        insights.sleep.hours.average === null
                            ? '—'
                            : `${insights.sleep.hours.average} h`
                    }
                    note={
                        insights.sleep.quality.average === null
                            ? 'Hours slept, from morning reviews.'
                            : `Hours slept, from morning reviews. Quality averaged ${insights.sleep.quality.average} of 5.`
                    }
                >
                    <BarChart
                        points={insights.sleep.hours.series}
                        max={10}
                        unit=" h"
                        hrefFor={ratingDrill}
                    />
                </Card>
            )}
            {insights.tasks && (
                <Card
                    title="Tasks completed"
                    figure={`${insights.tasks.completed}`}
                    note={`${insights.tasks.added} added in the same range.`}
                >
                    <BarChart points={insights.tasks.series} hrefFor={drill} />
                </Card>
            )}
            {insights.habits && (
                <Card
                    title="Habit adherence"
                    figure={
                        insights.habits.expected === 0
                            ? '—'
                            : `${insights.habits.done}/${insights.habits.expected}`
                    }
                    note="Done as planned. Extra days are not counted; flexible weekly habits count full weeks only."
                >
                    {insights.habits.list.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No habits in this range.
                        </p>
                    ) : (
                        <ul className="space-y-2 text-sm">
                            {insights.habits.list.map((habit) => (
                                <li key={habit.id} className="space-y-1">
                                    <div className="flex justify-between gap-2">
                                        <Link
                                            href={showHabit(habit.id)}
                                            className="underline-offset-4 hover:underline"
                                        >
                                            {habit.name}
                                        </Link>
                                        <span className="text-muted-foreground">
                                            {habit.expected === 0
                                                ? 'Not expected yet'
                                                : `${habit.done}/${habit.expected}`}
                                        </span>
                                    </div>
                                    <Meter percent={habit.percent} />
                                </li>
                            ))}
                        </ul>
                    )}
                </Card>
            )}
            {insights.recurring_overdue && (
                <Card
                    title="Repeating tasks done late"
                    note="Occurrences finished after the day they were due."
                >
                    {insights.recurring_overdue.list.length === 0 &&
                    insights.recurring_overdue.overdue_now.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            Nothing slipped.
                        </p>
                    ) : (
                        <ul className="space-y-1 text-sm">
                            {insights.recurring_overdue.list.map((task) => (
                                <li
                                    key={task.id}
                                    className="flex justify-between gap-2"
                                >
                                    <Link
                                        href={showTask(task.id)}
                                        className="underline-offset-4 hover:underline"
                                    >
                                        {task.title}
                                    </Link>
                                    <span className="text-muted-foreground">
                                        {task.late} of {task.completed} late
                                    </span>
                                </li>
                            ))}
                            {insights.recurring_overdue.overdue_now.map(
                                (task) => (
                                    <li
                                        key={`now-${task.id}`}
                                        className="flex justify-between gap-2"
                                    >
                                        <Link
                                            href={showTask(task.id)}
                                            className="underline-offset-4 hover:underline"
                                        >
                                            {task.title}
                                        </Link>
                                        <span className="text-destructive">
                                            Overdue since{' '}
                                            {formatDate(task.due_on)}
                                        </span>
                                    </li>
                                ),
                            )}
                        </ul>
                    )}
                </Card>
            )}
            {insights.life_areas && (
                <Card
                    title="Scheduled time by life area"
                    figure={minutes(insights.life_areas.total_minutes)}
                    note="Calendar time that was scheduled, not time actually spent. Overlapping events share their minutes. Areas come from tasks you blocked time for."
                >
                    {insights.life_areas.areas.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No timed events in this range.
                        </p>
                    ) : (
                        <ul className="space-y-2 text-sm">
                            {insights.life_areas.areas.map((area) => (
                                <li
                                    key={area.id ?? 'none'}
                                    className="space-y-1"
                                >
                                    <div className="flex justify-between gap-2">
                                        <span>{area.name}</span>
                                        <span className="text-muted-foreground">
                                            {minutes(area.minutes)}
                                        </span>
                                    </div>
                                    <Meter
                                        percent={
                                            !lifeAreas ||
                                            lifeAreas.total_minutes === 0
                                                ? null
                                                : (area.minutes /
                                                      lifeAreas.total_minutes) *
                                                  100
                                        }
                                        color={area.color}
                                    />
                                </li>
                            ))}
                        </ul>
                    )}
                </Card>
            )}
        </div>
    );
}
