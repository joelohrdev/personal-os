import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import { EmptyState, Page, Section } from '@/components/page';
import { WeatherButton } from '@/features/weather/weather-button';
import type { WeatherReport } from '@/features/weather/weather-button';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { DinnerDialog, DinnerSlot } from '@/features/calendar/dinners';
import type { Dinner } from '@/features/calendar/dinners';
import { EntryList } from '@/features/calendar/entries';
import { openQuickCapture } from '@/features/inbox/quick-capture';
import { HabitCheck } from '@/features/habits/habit-check';
import { habitProgress } from '@/features/habits/habit-fields';
import { TaskRow } from '@/features/tasks/task-row';
import { formatDate, formatTime, label } from '@/lib/format';
import { dashboard } from '@/routes';
import { show as showEvent } from '@/routes/calendar/events';
import { index as choresIndex } from '@/routes/chores';
import { update as updateChore } from '@/routes/chores/items';
import { show as showHabit } from '@/routes/habits';
import { index as inbox } from '@/routes/inbox';
import { show as showMaintenance } from '@/routes/maintenance';
import { show as showBill } from '@/routes/bills';
import { show as showBriefing } from '@/routes/briefings';
import { money } from '@/features/finance/money';
import { index as reminders } from '@/routes/reminders';
import { edit as review } from '@/routes/reviews';
import { index as tasksIndex, show as showTask } from '@/routes/tasks';
import type {
    CalendarEntry,
    DailyPriority,
    Reminder,
    ReviewType,
    Task,
    TodayHabit,
} from '@/types';
import { patchItem, saveInBackground } from '@/hooks/use-instant';

type Props = {
    today: string;
    period: 'morning' | 'afternoon' | 'evening';
    counts: {
        events: number;
        openTasks: number;
        overdue: number;
        inbox: number;
        completedToday: number;
    };
    priorities: DailyPriority[];
    schedule: CalendarEntry[];
    dinner: Dinner | null;
    tasks: Task[];
    overdueTasks: Task[];
    upcoming: CalendarEntry[];
    reviews: Partial<Record<ReviewType, 'draft' | 'completed'>>;
    reminders: Reminder[];
    maintenance: { id: number; title: string; due_on: string | null }[];
    bills: {
        id: number;
        name: string;
        amount: string;
        currency: string;
        next_due_on: string;
        autopay: boolean;
    }[];
    habits: TodayHabit[];
    chores: { id: number; room_name: string; task: string; done: boolean }[];
    canManageTasks: boolean;
    aiEnabled: boolean;
    hasWeatherLocation: boolean;
    weather?: WeatherReport | null;
};

function Stat({
    label: text,
    value,
    href,
}: {
    label: string;
    value: number;
    href: Parameters<typeof Link>[0]['href'];
}) {
    return (
        <Link href={href} className="surface p-3 hover:bg-accent">
            <span className="block font-serif text-3xl font-normal tabular-nums">
                {value}
            </span>
            <span className="text-xs text-muted-foreground">{text}</span>
        </Link>
    );
}

function Rituals({
    today,
    reviews,
    period,
}: Pick<Props, 'today' | 'reviews' | 'period'>) {
    const order: ReviewType[] =
        period === 'evening' ? ['evening', 'morning'] : ['morning', 'evening'];

    return (
        <Section title="Daily rituals">
            <ul className="divide-y surface">
                {order.map((type) => (
                    <li key={type}>
                        <Link
                            href={review({ date: today, type })}
                            className="flex justify-between p-3 text-sm hover:bg-accent"
                        >
                            <span>{label(type)} review</span>
                            <span className="text-muted-foreground">
                                {reviews[type]
                                    ? label(reviews[type])
                                    : 'Not started'}
                            </span>
                        </Link>
                    </li>
                ))}
            </ul>
        </Section>
    );
}

export default function Dashboard(props: Props) {
    const {
        today,
        period,
        counts,
        priorities,
        schedule,
        dinner,
        tasks,
        overdueTasks,
        upcoming,
        reviews,
        reminders: unread,
        maintenance,
        bills,
        habits,
        chores,
        canManageTasks,
        aiEnabled,
        hasWeatherLocation,
        weather,
    } = props;
    const [editingDinner, setEditingDinner] = useState(false);
    const needsAttention =
        overdueTasks.length > 0 ||
        counts.inbox > 0 ||
        unread.length > 0 ||
        maintenance.length > 0 ||
        bills.length > 0;

    return (
        <>
            <Head title="Today" />
            <Page
                wide
                title={`Good ${period}.`}
                description={formatDate(today, {
                    weekday: 'long',
                    month: 'long',
                    day: 'numeric',
                })}
                actions={
                    <div className="flex flex-wrap gap-2">
                        <WeatherButton
                            weather={weather}
                            hasLocation={hasWeatherLocation}
                            today={today}
                        />
                        {aiEnabled && (
                            <Button variant="outline" asChild>
                                <Link href={showBriefing('daily')}>
                                    Briefing
                                </Link>
                            </Button>
                        )}
                        <Button onClick={openQuickCapture}>Capture</Button>
                    </div>
                }
            >
                <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <Stat
                        label="Events today"
                        value={counts.events}
                        href={dashboard()}
                    />
                    <Stat
                        label="Open tasks today"
                        value={counts.openTasks}
                        href={tasksIndex({ query: { view: 'today' } })}
                    />
                    <Stat
                        label="Overdue"
                        value={counts.overdue}
                        href={tasksIndex({ query: { view: 'overdue' } })}
                    />
                    <Stat
                        label="Completed today"
                        value={counts.completedToday}
                        href={tasksIndex({ query: { view: 'completed' } })}
                    />
                </div>

                {period === 'evening' && (
                    <Rituals today={today} reviews={reviews} period={period} />
                )}

                <div className="grid gap-6 md:grid-cols-2 [&>*]:min-w-0">
                    <Section title="Today’s schedule">
                        <DinnerSlot
                            day={today}
                            dinner={dinner ?? undefined}
                            onEdit={() => setEditingDinner(true)}
                            className="-mx-1.5 -mt-1 mb-1 px-1.5 py-1 text-sm"
                        />
                        {schedule.length === 0 ? (
                            <EmptyState>Nothing scheduled today.</EmptyState>
                        ) : (
                            <EntryList entries={schedule} day={today} />
                        )}
                    </Section>

                    <Section title="Today’s three priorities">
                        {priorities.length === 0 ? (
                            <EmptyState>
                                No priorities yet.{' '}
                                <Link
                                    href={review({
                                        date: today,
                                        type: 'morning',
                                    })}
                                    className="underline"
                                >
                                    Choose them in your morning review
                                </Link>
                                .
                            </EmptyState>
                        ) : (
                            <ul className="divide-y surface">
                                {priorities.map((priority) => (
                                    <TaskRow
                                        key={priority.id}
                                        task={priority.task}
                                        today={today}
                                        canManage={canManageTasks}
                                    />
                                ))}
                            </ul>
                        )}
                    </Section>

                    {habits.length > 0 && (
                        <Section title="Habits">
                            <ul className="divide-y surface">
                                {habits.map((habit) => (
                                    <li
                                        key={habit.id}
                                        className="flex items-center gap-3 p-3 text-sm"
                                    >
                                        <HabitCheck
                                            habitId={habit.id}
                                            name={habit.name}
                                            day={habit.today}
                                        />
                                        <Link
                                            href={showHabit(habit.id)}
                                            className="flex min-w-0 flex-1 flex-col"
                                        >
                                            <span>{habit.name}</span>
                                            {habitProgress(habit) && (
                                                <span className="text-xs text-muted-foreground">
                                                    {habitProgress(habit)}
                                                </span>
                                            )}
                                        </Link>
                                        <span className="text-xs text-muted-foreground">
                                            {habit.week
                                                ? `${habit.week.done}/${habit.week.target} this week`
                                                : habit.streak > 0
                                                  ? `${habit.streak}-day streak`
                                                  : ''}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        </Section>
                    )}

                    {chores.length > 0 && (
                        <Section
                            title={`Chores · ${chores.filter((chore) => chore.done).length} of ${chores.length} done`}
                        >
                            <ul className="divide-y surface">
                                {chores.map((chore) => (
                                    <li
                                        key={chore.id}
                                        className="flex items-start gap-3 p-3 text-sm"
                                    >
                                        <Checkbox
                                            className="mt-0.5"
                                            checked={chore.done}
                                            aria-label={`${chore.room_name}: ${chore.task}`}
                                            onCheckedChange={(on) =>
                                                saveInBackground(
                                                    'patch',
                                                    updateChore.url(chore.id),
                                                    { done: on === true },
                                                    {
                                                        optimistic: patchItem(
                                                            'chores',
                                                            chore.id,
                                                            {
                                                                done:
                                                                    on === true,
                                                            },
                                                        ),
                                                    },
                                                )
                                            }
                                        />
                                        <Link
                                            href={choresIndex()}
                                            className="min-w-0 flex-1"
                                        >
                                            <span className="block font-medium">
                                                {chore.room_name}
                                            </span>
                                            <span
                                                className={
                                                    chore.done
                                                        ? 'text-muted-foreground line-through'
                                                        : 'text-muted-foreground'
                                                }
                                            >
                                                {chore.task}
                                            </span>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </Section>
                    )}
                </div>

                <div className="grid gap-6 md:grid-cols-2 [&>*]:min-w-0">
                    <Section title="Tasks for today">
                        {tasks.length === 0 ? (
                            <EmptyState>
                                Nothing planned or due today.
                            </EmptyState>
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

                    <Section title="Needs attention">
                        {!needsAttention ? (
                            <EmptyState>All clear.</EmptyState>
                        ) : (
                            <ul className="divide-y surface text-sm">
                                {counts.inbox > 0 && (
                                    <li>
                                        <Link
                                            href={inbox()}
                                            className="block p-3 hover:bg-accent"
                                        >
                                            {counts.inbox} item
                                            {counts.inbox === 1 ? '' : 's'} in
                                            your inbox to process
                                        </Link>
                                    </li>
                                )}
                                {unread.map((reminder) => (
                                    <li key={`reminder-${reminder.id}`}>
                                        <Link
                                            href={reminders()}
                                            className="block p-3 hover:bg-accent"
                                        >
                                            Reminder: {reminder.title}
                                        </Link>
                                    </li>
                                ))}
                                {maintenance.map((item) => (
                                    <li key={`maintenance-${item.id}`}>
                                        <Link
                                            href={showMaintenance(item.id)}
                                            className="flex justify-between gap-3 p-3 hover:bg-accent"
                                        >
                                            <span className="truncate">
                                                {item.title}
                                            </span>
                                            <span className="shrink-0 text-muted-foreground">
                                                {item.due_on
                                                    ? `Due ${formatDate(item.due_on)}`
                                                    : 'Due by mileage'}
                                            </span>
                                        </Link>
                                    </li>
                                ))}
                                {bills.map((bill) => (
                                    <li key={`bill-${bill.id}`}>
                                        <Link
                                            href={showBill(bill.id)}
                                            className="flex justify-between gap-3 p-3 hover:bg-accent"
                                        >
                                            <span className="truncate">
                                                {bill.name}:{' '}
                                                {money(
                                                    bill.amount,
                                                    bill.currency,
                                                )}
                                                {bill.autopay && ' (autopay)'}
                                            </span>
                                            <span
                                                className={
                                                    bill.next_due_on < today
                                                        ? 'shrink-0 text-destructive-foreground'
                                                        : 'shrink-0 text-muted-foreground'
                                                }
                                            >
                                                Due{' '}
                                                {formatDate(bill.next_due_on)}
                                            </span>
                                        </Link>
                                    </li>
                                ))}
                                {overdueTasks.map((task) => (
                                    <li key={task.id}>
                                        <Link
                                            href={showTask(task.id)}
                                            className="flex justify-between gap-3 p-3 hover:bg-accent"
                                        >
                                            <span className="truncate">
                                                {task.title}
                                            </span>
                                            <span className="shrink-0 text-destructive-foreground">
                                                Due{' '}
                                                {formatDate(
                                                    task.due_on ?? today,
                                                )}
                                            </span>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Section>
                </div>

                <div className="grid gap-6 md:grid-cols-2 [&>*]:min-w-0">
                    <Section title="Coming up this week">
                        {upcoming.length === 0 ? (
                            <EmptyState>
                                Nothing in the next seven days.
                            </EmptyState>
                        ) : (
                            <ul className="divide-y surface text-sm">
                                {upcoming.map((entry) => (
                                    <li key={entry.key}>
                                        <Link
                                            href={
                                                entry.kind === 'task'
                                                    ? showTask(entry.id)
                                                    : showEvent(entry.id)
                                            }
                                            className="flex justify-between gap-3 p-3 hover:bg-accent"
                                        >
                                            <span className="truncate">
                                                {entry.kind === 'task'
                                                    ? `Due: ${entry.title}`
                                                    : entry.title}
                                            </span>
                                            <span className="shrink-0 text-muted-foreground">
                                                {formatDate(entry.start_date, {
                                                    weekday: 'short',
                                                    month: 'short',
                                                    day: 'numeric',
                                                })}{' '}
                                                {formatTime(entry.start_time)}
                                            </span>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Section>
                    {period !== 'evening' && (
                        <Rituals
                            today={today}
                            reviews={reviews}
                            period={period}
                        />
                    )}
                </div>
            </Page>
            <DinnerDialog
                day={editingDinner ? today : null}
                dinner={dinner ?? undefined}
                onClose={() => setEditingDinner(false)}
            />
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [{ title: 'Today', href: dashboard() }],
};
