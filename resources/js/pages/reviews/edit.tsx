import { Form, Head, Link } from '@inertiajs/react';
import DailyReviewController from '@/actions/App/Domains/Reviews/Http/Controllers/DailyReviewController';
import {
    SelectField,
    TextareaField,
    TextField,
} from '@/components/form-fields';
import { Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { EntryList } from '@/features/calendar/entries';
import { CarryOver } from '@/features/reviews/carry-over';
import { PrioritiesEditor } from '@/features/reviews/priorities-editor';
import { TaskRow } from '@/features/tasks/task-row';
import { formatDate, label } from '@/lib/format';
import { edit, index } from '@/routes/reviews';
import type {
    CalendarEntry,
    DailyPriority,
    DailyReview,
    ReviewType,
    Task,
} from '@/types';

type Props = {
    date: string;
    today: string;
    tomorrow: string;
    type: ReviewType;
    questions: { key: string; label: string }[];
    asksAboutSleep: boolean;
    review: DailyReview | null;
    priorities: DailyPriority[];
    taskChoices: { id: number; title: string }[];
    entries: CalendarEntry[];
    tasks: Task[];
    canManageTasks: boolean;
};

const scale = [1, 2, 3, 4, 5].map((value) => ({ value, label: String(value) }));

export default function ReviewEdit(props: Props) {
    const {
        date,
        today,
        tomorrow,
        type,
        questions,
        asksAboutSleep,
        review,
        priorities,
        taskChoices,
        entries,
        tasks,
        canManageTasks,
    } = props;
    const completed = review?.status === 'completed';

    return (
        <>
            <Head title={`${label(type)} review`} />
            <Page
                title={`${label(type)} review`}
                description={`${formatDate(date, { weekday: 'long', month: 'long', day: 'numeric' })}${completed ? ' · Completed' : review ? ' · Draft' : ''}`}
                actions={
                    <Button asChild variant="ghost">
                        <Link
                            href={edit({
                                date,
                                type:
                                    type === 'morning' ? 'evening' : 'morning',
                            })}
                        >
                            {type === 'morning' ? 'Evening' : 'Morning'} review
                        </Link>
                    </Button>
                }
            >
                <div className="grid gap-6 lg:grid-cols-[1fr_18rem]">
                    <Form
                        key={`${date}-${type}-${review?.status}`}
                        {...DailyReviewController.update.form({ date, type })}
                        options={{ preserveScroll: true }}
                        className="space-y-4"
                    >
                        {({ errors, processing }) => (
                            <>
                                <p className="text-sm text-muted-foreground">
                                    Every question is optional. Skip anything
                                    that doesn’t fit today.
                                </p>
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <SelectField
                                        label="Mood (1–5)"
                                        name="mood"
                                        placeholder="Skip"
                                        defaultValue={review?.mood ?? ''}
                                        options={scale}
                                        error={errors.mood}
                                    />
                                    <SelectField
                                        label="Energy (1–5)"
                                        name="energy"
                                        placeholder="Skip"
                                        defaultValue={review?.energy ?? ''}
                                        options={scale}
                                        error={errors.energy}
                                    />
                                    <SelectField
                                        label="Stress (1–5, 5 = very stressed)"
                                        name="stress"
                                        placeholder="Skip"
                                        defaultValue={review?.stress ?? ''}
                                        options={scale}
                                        error={errors.stress}
                                    />
                                    {asksAboutSleep && (
                                        <>
                                            <SelectField
                                                label="Sleep quality (1–5)"
                                                name="sleep_quality"
                                                placeholder="Skip"
                                                defaultValue={
                                                    review?.sleep_quality ?? ''
                                                }
                                                options={scale}
                                                error={errors.sleep_quality}
                                            />
                                            <TextField
                                                label="Hours slept"
                                                name="sleep_hours"
                                                type="number"
                                                min={0}
                                                max={24}
                                                step={0.5}
                                                defaultValue={
                                                    review?.sleep_hours ?? ''
                                                }
                                                error={errors.sleep_hours}
                                            />
                                        </>
                                    )}
                                </div>
                                {questions.map((question) => (
                                    <TextareaField
                                        key={question.key}
                                        label={question.label}
                                        id={`answer-${question.key}`}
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
                                <div className="flex flex-wrap gap-2">
                                    <Button
                                        name="status"
                                        value="completed"
                                        disabled={processing}
                                        data-test="complete-review-button"
                                    >
                                        {completed ? 'Save' : 'Complete review'}
                                    </Button>
                                    <Button
                                        name="status"
                                        value="draft"
                                        variant="secondary"
                                        disabled={processing}
                                        data-test="save-draft-button"
                                    >
                                        {completed
                                            ? 'Reopen as draft'
                                            : 'Save draft'}
                                    </Button>
                                </div>
                            </>
                        )}
                    </Form>

                    <aside className="space-y-6">
                        <Section
                            title={
                                type === 'morning'
                                    ? 'Three priorities'
                                    : 'Today’s priorities'
                            }
                        >
                            {type === 'morning' ? (
                                <PrioritiesEditor
                                    date={date}
                                    priorities={priorities}
                                    taskChoices={taskChoices}
                                    canCreateTasks={canManageTasks}
                                />
                            ) : (
                                <>
                                    {priorities.length === 0 ? (
                                        <p className="text-sm text-muted-foreground">
                                            No priorities were set.
                                        </p>
                                    ) : (
                                        <ul className="divide-y rounded-lg border">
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
                                    {canManageTasks && (
                                        <CarryOver
                                            date={date}
                                            priorities={priorities}
                                        />
                                    )}
                                    <Link
                                        href={edit({
                                            date: tomorrow,
                                            type: 'morning',
                                        })}
                                        className="block text-sm underline"
                                    >
                                        Plan tomorrow
                                    </Link>
                                </>
                            )}
                        </Section>
                        <Section title="Schedule">
                            {entries.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    Nothing scheduled.
                                </p>
                            ) : (
                                <EntryList entries={entries} day={date} />
                            )}
                        </Section>
                        <Section title="Tasks for the day">
                            {tasks.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    No tasks planned or due.
                                </p>
                            ) : (
                                <ul className="divide-y rounded-lg border">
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
                    </aside>
                </div>
            </Page>
        </>
    );
}

ReviewEdit.layout = { breadcrumbs: [{ title: 'Daily review', href: index() }] };
