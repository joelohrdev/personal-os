import { Form, Head, Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import MonthlyReviewController from '@/actions/App/Domains/Reviews/Http/Controllers/MonthlyReviewController';
import { TextareaField } from '@/components/form-fields';
import { Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { InsightSections } from '@/features/insights/insight-sections';
import { formatDate } from '@/lib/format';
import { index as insightsIndex } from '@/routes/insights';
import { index, monthly } from '@/routes/reviews';
import { edit as monthlyEdit } from '@/routes/reviews/monthly';
import type { Insights } from '@/types';

type Props = {
    month: string;
    previousMonth: string;
    nextMonth: string;
    questions: { key: string; label: string }[];
    review: {
        id: number;
        status: 'draft' | 'completed';
        answers: Record<string, string>;
        summary_saved_at: string | null;
        completed_at: string | null;
    } | null;
    summary: Insights;
    isSnapshot: boolean;
};

export default function MonthlyReviewPage({
    month,
    previousMonth,
    nextMonth,
    questions,
    review,
    summary,
    isSnapshot,
}: Props) {
    const completed = review?.status === 'completed';
    const name = formatDate(month, { month: 'long', year: 'numeric' });

    return (
        <>
            <Head title={`Monthly review · ${name}`} />
            <Page
                title={`Monthly review · ${name}`}
                description="What the month's records show, and what you make of them. Private to you."
                actions={
                    <div className="flex gap-1">
                        <Button asChild variant="ghost" size="icon">
                            <Link
                                href={monthlyEdit(previousMonth)}
                                aria-label="Previous month"
                            >
                                <ChevronLeft />
                            </Link>
                        </Button>
                        <Button asChild variant="ghost">
                            <Link href={monthly()}>Latest</Link>
                        </Button>
                        <Button asChild variant="ghost" size="icon">
                            <Link
                                href={monthlyEdit(nextMonth)}
                                aria-label="Next month"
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

                <Section title="The month in numbers">
                    {summary.period.tracked_days === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No data: this month is before you started using
                            Personal OS.
                        </p>
                    ) : (
                        <>
                            <InsightSections insights={summary} />
                            <Link
                                href={insightsIndex({
                                    query: {
                                        from: summary.period.from,
                                        to: summary.period.to,
                                    },
                                })}
                                className="text-sm underline"
                            >
                                Explore this month in Insights
                            </Link>
                        </>
                    )}
                </Section>

                <Form
                    key={`${month}-${review?.status}`}
                    {...MonthlyReviewController.update.form(month)}
                    options={{ preserveScroll: true }}
                    className="space-y-6"
                >
                    {({ errors, processing }) => (
                        <>
                            <Section title="Reflect">
                                {questions.map((question) => (
                                    <TextareaField
                                        key={question.key}
                                        label={question.label}
                                        id={`monthly-${question.key}`}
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

MonthlyReviewPage.layout = {
    breadcrumbs: [
        { title: 'Reviews', href: index() },
        { title: 'Monthly review', href: monthly() },
    ],
};
