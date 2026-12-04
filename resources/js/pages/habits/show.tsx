import { Form, Head, Link, router } from '@inertiajs/react';
import { Pencil, Plus } from 'lucide-react';
import { useState } from 'react';
import HabitController from '@/actions/App/Domains/Habits/Http/Controllers/HabitController';
import HabitLogController from '@/actions/App/Domains/Habits/Http/Controllers/HabitLogController';
import { DeleteButton } from '@/components/delete-button';
import { FormDialog } from '@/components/form-dialog';
import { TextField } from '@/components/form-fields';
import InputError from '@/components/input-error';
import { Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { DialogFooter } from '@/components/ui/dialog';
import { HabitCheck } from '@/features/habits/habit-check';
import { describeSchedule, HabitFields } from '@/features/habits/habit-fields';
import { formatDate } from '@/lib/format';
import { show as showGoal } from '@/routes/goals';
import { archive, destroy, index } from '@/routes/habits';
import type { Habit, HabitSchedule } from '@/types';

type Props = {
    today: string;
    habit: Habit;
    logs: {
        id: number;
        local_date: string;
        value: string;
        notes: string | null;
    }[];
    schedules: HabitSchedule[];
    lifeAreas: { id: number; name: string }[];
    goals: { id: number; title: string }[];
};

export default function HabitShow({
    today,
    habit,
    logs,
    schedules,
    lifeAreas,
    goals,
}: Props) {
    const weeks = Array.from(
        { length: Math.ceil(habit.stats.days.length / 7) },
        (_, week) => habit.stats.days.slice(week * 7, week * 7 + 7),
    );

    return (
        <>
            <Head title={habit.name} />
            <Page
                title={habit.name}
                description={describeSchedule(habit)}
                actions={
                    <div className="flex flex-wrap gap-2">
                        <Button
                            variant="ghost"
                            size="sm"
                            onClick={() =>
                                router.post(
                                    archive.url(habit.id),
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                        >
                            {habit.archived_at ? 'Restore' : 'Archive'}
                        </Button>
                        <DeleteButton
                            href={destroy(habit.id)}
                            title={`Delete ${habit.name}?`}
                            description="The habit and all of its history are deleted. Archive it instead to keep the history."
                        />
                        <EditHabitDialog
                            habit={habit}
                            today={today}
                            schedules={schedules}
                            lifeAreas={lifeAreas}
                            goals={goals}
                        />
                        <LogDayDialog habit={habit} today={today} />
                    </div>
                }
            >
                <div className="grid grid-cols-3 gap-3 text-center">
                    <div className="surface p-3">
                        <p className="text-xl font-semibold">
                            {habit.stats.streak}
                        </p>
                        <p className="text-xs text-muted-foreground">
                            Current streak (
                            {habit.schedule === 'weekly' ? 'weeks' : 'days'})
                        </p>
                    </div>
                    <div className="surface p-3">
                        <p className="text-xl font-semibold">
                            {habit.stats.adherence === null
                                ? '—'
                                : `${habit.stats.adherence}%`}
                        </p>
                        <p className="text-xs text-muted-foreground">
                            {habit.stats.adherence === null
                                ? 'Too new to measure'
                                : 'Done as planned, last 4 weeks'}
                        </p>
                    </div>
                    <div className="surface p-3">
                        <p className="text-xl font-semibold">
                            {habit.stats.week
                                ? `${habit.stats.week.done}/${habit.stats.week.target}`
                                : habit.stats.today.done
                                  ? 'Done'
                                  : '—'}
                        </p>
                        <p className="text-xs text-muted-foreground">
                            {habit.stats.week ? 'This week' : 'Today'}
                        </p>
                    </div>
                </div>
                {habit.goal && (
                    <p className="text-sm">
                        Supports{' '}
                        <Link
                            href={showGoal(habit.goal.id)}
                            className="underline"
                        >
                            {habit.goal.title}
                        </Link>
                    </p>
                )}

                <Section title="Last 12 weeks">
                    <div
                        className="flex gap-1 overflow-x-auto"
                        role="grid"
                        aria-label="History"
                    >
                        {weeks.map((week) => (
                            <div
                                key={week[0].date}
                                role="row"
                                className="flex flex-col gap-1"
                            >
                                {week.map((day) => (
                                    <HabitCheck
                                        key={day.date}
                                        habitId={habit.id}
                                        name={habit.name}
                                        day={day}
                                        size="sm"
                                        disabled={
                                            day.date < habit.starts_on ||
                                            day.date > today
                                        }
                                    />
                                ))}
                            </div>
                        ))}
                    </div>
                </Section>

                {logs.length > 0 && (
                    <Section title="Logged days">
                        <ul className="space-y-1 text-sm">
                            {logs.map((log) => (
                                <li key={log.id}>
                                    <span className="text-muted-foreground">
                                        {formatDate(log.local_date, {
                                            weekday: 'short',
                                            month: 'short',
                                            day: 'numeric',
                                        })}
                                    </span>{' '}
                                    {Number(log.value)} {habit.unit}
                                    {log.notes && (
                                        <span className="text-muted-foreground">
                                            {' '}
                                            · {log.notes}
                                        </span>
                                    )}
                                </li>
                            ))}
                        </ul>
                    </Section>
                )}
            </Page>
        </>
    );
}

function LogDayDialog({ habit, today }: { habit: Habit; today: string }) {
    return (
        <FormDialog
            title="Log a day"
            trigger={
                <Button size="sm">
                    <Plus aria-hidden />
                    Log a day
                </Button>
            }
        >
            {(close) => (
                <LogDayForm habit={habit} today={today} onSaved={close} />
            )}
        </FormDialog>
    );
}

function LogDayForm({
    habit,
    today,
    onSaved,
}: {
    habit: Habit;
    today: string;
    onSaved: () => void;
}) {
    const [date, setDate] = useState(today);

    return (
        <Form
            {...HabitLogController.update.form({
                habit: habit.id,
                date,
            })}
            options={{ preserveScroll: true }}
            resetOnSuccess={['value', 'notes']}
            onSuccess={onSaved}
            className="space-y-4"
        >
            {({ errors, processing }) => (
                <>
                    <div className="grid gap-3 sm:grid-cols-2">
                        <TextField
                            label="Day"
                            id="log-date"
                            type="date"
                            value={date}
                            max={today}
                            min={habit.starts_on}
                            onChange={(event) => setDate(event.target.value)}
                        />
                        <TextField
                            label={
                                habit.unit ? `Value (${habit.unit})` : 'Value'
                            }
                            id="log-value"
                            name="value"
                            type="number"
                            step="any"
                            min={0}
                            placeholder={Number(habit.target).toString()}
                            error={errors.value}
                        />
                        <TextField
                            label="Note"
                            id="log-notes"
                            name="notes"
                            error={errors.notes}
                        />
                        <InputError message={errors.date} />
                    </div>
                    <DialogFooter>
                        <Button disabled={processing}>Save</Button>
                    </DialogFooter>
                </>
            )}
        </Form>
    );
}

function EditHabitDialog({
    habit,
    today,
    schedules,
    lifeAreas,
    goals,
}: {
    habit: Habit;
    today: string;
    schedules: HabitSchedule[];
    lifeAreas: { id: number; name: string }[];
    goals: { id: number; title: string }[];
}) {
    return (
        <FormDialog
            title={`Edit ${habit.name}`}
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
                    key={habit.id}
                    {...HabitController.update.form(habit.id)}
                    options={{ preserveScroll: true }}
                    onSuccess={close}
                    className="space-y-4"
                >
                    {({ errors, processing }) => (
                        <>
                            <HabitFields
                                habit={habit}
                                today={today}
                                schedules={schedules}
                                lifeAreas={lifeAreas}
                                goals={goals}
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

HabitShow.layout = { breadcrumbs: [{ title: 'Habits', href: index() }] };
