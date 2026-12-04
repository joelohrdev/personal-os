import { Form, Head, Link } from '@inertiajs/react';
import { SlidersHorizontal } from 'lucide-react';
import InsightsController from '@/actions/App/Domains/Insights/Http/Controllers/InsightsController';
import { FormDialog } from '@/components/form-dialog';
import InputError from '@/components/input-error';
import { Page } from '@/components/page';
import { Button } from '@/components/ui/button';
import { DialogFooter } from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { DatePicker } from '@/components/date-picker';
import { Checkbox } from '@/components/ui/checkbox';
import { InsightSections } from '@/features/insights/insight-sections';
import { formatDate } from '@/lib/format';
import { index } from '@/routes/insights';
import { edit as editReview } from '@/routes/reviews';
import type { InsightMetricOption, InsightPoint, Insights } from '@/types';

type Props = {
    today: string;
    metrics: InsightMetricOption[];
    insights: Insights;
    errors?: Record<string, string>;
};

const shift = (date: string, days: number) => {
    const value = new Date(`${date}T00:00:00Z`);
    value.setUTCDate(value.getUTCDate() + days);

    return value.toISOString().slice(0, 10);
};

export default function InsightsIndex({
    today,
    metrics,
    insights,
    errors = {},
}: Props) {
    const { period } = insights;
    const presets = [
        { label: '7 days', days: 7 },
        { label: '30 days', days: 30 },
        { label: '90 days', days: 90 },
        { label: '12 months', days: 365 },
    ];

    // A day opens its evening review; a week narrows the range to that week.
    const drill = (point: InsightPoint) =>
        period.grouping === 'week'
            ? index({
                  query: {
                      from: point.date,
                      to:
                          shift(point.date, 6) > period.to
                              ? period.to
                              : shift(point.date, 6),
                  },
              })
            : index({ query: { from: point.date, to: point.date } });
    const ratingDrill = (point: InsightPoint) =>
        period.grouping === 'week'
            ? drill(point)
            : editReview({ date: point.date, type: 'evening' });

    return (
        <>
            <Head title="Insights" />
            <Page
                title="Insights"
                description={`${formatDate(period.from, { month: 'short', day: 'numeric', year: 'numeric' })} – ${formatDate(period.to, { month: 'short', day: 'numeric', year: 'numeric' })}. Facts from your own records, private to you.`}
                actions={
                    <FormDialog
                        title="Metrics shown"
                        description="Turn off anything you would rather not see. Turned-off metrics are not calculated."
                        trigger={
                            <Button variant="outline" size="sm">
                                <SlidersHorizontal aria-hidden />
                                Customize
                            </Button>
                        }
                    >
                        {(close) => (
                            <Form
                                {...InsightsController.updateMetrics.form()}
                                options={{ preserveScroll: true }}
                                onSuccess={close}
                                className="space-y-4"
                            >
                                {({ processing }) => (
                                    <>
                                        <div className="grid gap-2 sm:grid-cols-2">
                                            {metrics.map((metric) => (
                                                <label
                                                    key={metric.key}
                                                    className="flex items-center gap-2 text-sm"
                                                >
                                                    <Checkbox
                                                        name="hidden[]"
                                                        value={String(
                                                            metric.key,
                                                        )}
                                                        defaultChecked={
                                                            !metric.enabled
                                                        }
                                                    />
                                                    Hide{' '}
                                                    {metric.label.toLowerCase()}
                                                </label>
                                            ))}
                                        </div>
                                        <DialogFooter>
                                            <Button disabled={processing}>
                                                Save
                                            </Button>
                                        </DialogFooter>
                                    </>
                                )}
                            </Form>
                        )}
                    </FormDialog>
                }
            >
                <div className="flex flex-wrap items-end gap-3">
                    <div className="flex flex-wrap gap-1">
                        {presets.map((preset) => (
                            <Button
                                key={preset.days}
                                variant="outline"
                                size="sm"
                                asChild
                            >
                                <Link
                                    href={index({
                                        query: {
                                            from: shift(today, 1 - preset.days),
                                            to: today,
                                        },
                                    })}
                                >
                                    {preset.label}
                                </Link>
                            </Button>
                        ))}
                    </div>
                    <Form
                        action={index()}
                        method="get"
                        className="flex flex-wrap items-end gap-2"
                    >
                        <div className="grid gap-1">
                            <Label htmlFor="from">From</Label>
                            <DatePicker
                                id="from"
                                name="from"
                                required
                                defaultValue={period.from}
                                className="w-48"
                            />
                        </div>
                        <div className="grid gap-1">
                            <Label htmlFor="to">To</Label>
                            <DatePicker
                                id="to"
                                name="to"
                                required
                                defaultValue={period.to}
                                className="w-48"
                            />
                        </div>
                        <Button variant="secondary">Show</Button>
                    </Form>
                </div>
                <InputError message={errors.from} />
                {period.grouping === 'week' && (
                    <p className="text-xs text-muted-foreground">
                        Long ranges are charted by week. Select a week to see it
                        day by day.
                    </p>
                )}

                <InsightSections
                    insights={insights}
                    drill={drill}
                    ratingDrill={ratingDrill}
                />
            </Page>
        </>
    );
}

InsightsIndex.layout = { breadcrumbs: [{ title: 'Insights', href: index() }] };
