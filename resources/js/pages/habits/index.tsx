import { Form, Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import HabitController from '@/actions/App/Domains/Habits/Http/Controllers/HabitController';
import { FormDialog } from '@/components/form-dialog';
import { EmptyState, Page } from '@/components/page';
import { Button } from '@/components/ui/button';
import { DialogFooter } from '@/components/ui/dialog';
import { HabitCheck } from '@/features/habits/habit-check';
import { describeSchedule, HabitFields } from '@/features/habits/habit-fields';
import { index, show } from '@/routes/habits';
import type { Habit, HabitSchedule } from '@/types';

type Props = {
    today: string;
    showArchived: boolean;
    habits: Habit[];
    schedules: HabitSchedule[];
    lifeAreas: { id: number; name: string }[];
    goals: { id: number; title: string }[];
};

export default function HabitsIndex({
    today,
    showArchived,
    habits,
    schedules,
    lifeAreas,
    goals,
}: Props) {
    return (
        <>
            <Head title="Habits" />
            <Page
                title="Habits"
                description="Small things done often. Private to you."
                actions={
                    <div className="flex gap-2">
                        <Button asChild variant="ghost" size="sm">
                            <Link
                                href={index.url({
                                    query: {
                                        archived: showArchived ? undefined : 1,
                                    },
                                })}
                                preserveScroll
                                aria-pressed={showArchived}
                            >
                                {showArchived
                                    ? 'Hide archived'
                                    : 'Show archived'}
                            </Link>
                        </Button>
                        <FormDialog
                            title="Add a habit"
                            className="sm:max-w-2xl"
                            trigger={
                                <Button size="sm">
                                    <Plus aria-hidden />
                                    Add a habit
                                </Button>
                            }
                        >
                            {(close) => (
                                <Form
                                    {...HabitController.store.form()}
                                    resetOnSuccess
                                    options={{ preserveScroll: true }}
                                    onSuccess={close}
                                    className="space-y-4"
                                >
                                    {({ errors, processing }) => (
                                        <>
                                            <HabitFields
                                                today={today}
                                                schedules={schedules}
                                                lifeAreas={lifeAreas}
                                                goals={goals}
                                                errors={errors}
                                            />
                                            <DialogFooter>
                                                <Button disabled={processing}>
                                                    Add habit
                                                </Button>
                                            </DialogFooter>
                                        </>
                                    )}
                                </Form>
                            )}
                        </FormDialog>
                    </div>
                }
            >
                {habits.length === 0 ? (
                    <EmptyState>No habits yet.</EmptyState>
                ) : (
                    <ul className="divide-y surface">
                        {habits.map((habit) => (
                            <li
                                key={habit.id}
                                className="flex flex-wrap items-center gap-3 p-3"
                            >
                                <div className="min-w-40 flex-1">
                                    <Link
                                        href={show(habit.id)}
                                        className="font-medium underline-offset-4 hover:underline"
                                    >
                                        {habit.name}
                                    </Link>
                                    <p className="text-xs text-muted-foreground">
                                        {describeSchedule(habit)}
                                        {habit.archived_at && ' · archived'}
                                    </p>
                                </div>
                                <div
                                    className="flex gap-1"
                                    aria-label={`Last two weeks of ${habit.name}`}
                                >
                                    {habit.stats.days.map((day) => (
                                        <HabitCheck
                                            key={day.date}
                                            habitId={habit.id}
                                            name={habit.name}
                                            day={day}
                                            size="sm"
                                            disabled={
                                                day.date < habit.starts_on ||
                                                habit.archived_at !== null
                                            }
                                        />
                                    ))}
                                </div>
                                <div className="w-36 text-right text-xs text-muted-foreground">
                                    {habit.stats.week && (
                                        <span className="block">
                                            This week {habit.stats.week.done}/
                                            {habit.stats.week.target}
                                        </span>
                                    )}
                                    <span className="block">
                                        Streak {habit.stats.streak}{' '}
                                        {habit.schedule === 'weekly'
                                            ? 'wk'
                                            : 'd'}
                                    </span>
                                    <span className="block">
                                        {habit.stats.adherence === null
                                            ? 'Too new to measure'
                                            : `${habit.stats.adherence}% over 4 weeks`}
                                    </span>
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
            </Page>
        </>
    );
}

HabitsIndex.layout = { breadcrumbs: [{ title: 'Habits', href: index() }] };
