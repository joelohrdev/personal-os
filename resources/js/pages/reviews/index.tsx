import { Form, Head, Link } from '@inertiajs/react';
import { EmptyState, Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDate, label } from '@/lib/format';
import { edit, index, weekly } from '@/routes/reviews';
import type { DailyReview, Paginated, ReviewType } from '@/types';

type Props = {
    today: string;
    todays: Partial<Record<ReviewType, Pick<DailyReview, 'id' | 'status'>>>;
    search: string;
    reviews: Paginated<DailyReview>;
};

export default function ReviewsIndex({
    today,
    todays,
    search,
    reviews,
}: Props) {
    return (
        <>
            <Head title="Daily review" />
            <Page
                title="Daily review"
                description="A few minutes in the morning to plan and in the evening to reflect. Private to you."
            >
                <div className="grid gap-3 sm:grid-cols-2">
                    {(['morning', 'evening'] as const).map((type) => (
                        <Link
                            key={type}
                            href={edit({ date: today, type })}
                            className="rounded-lg border p-4 hover:bg-accent"
                        >
                            <span className="block font-medium">
                                {label(type)} review
                            </span>
                            <span className="text-sm text-muted-foreground">
                                {todays[type]
                                    ? label(todays[type].status)
                                    : 'Not started'}
                            </span>
                        </Link>
                    ))}
                    <Link
                        href={weekly()}
                        className="rounded-lg border p-4 hover:bg-accent sm:col-span-2"
                    >
                        <span className="block font-medium">Weekly review</span>
                        <span className="text-sm text-muted-foreground">
                            Clear the inbox, look back, plan next week.
                        </span>
                    </Link>
                </div>

                <Section title="History">
                    <Form action={index()} method="get" className="flex gap-2">
                        <Input
                            name="search"
                            defaultValue={search}
                            aria-label="Search answers"
                            placeholder="Search your answers…"
                        />
                        <Button variant="secondary">Search</Button>
                    </Form>
                    {reviews.data.length === 0 ? (
                        <EmptyState>
                            {search ? 'No reviews match.' : 'No reviews yet.'}
                        </EmptyState>
                    ) : (
                        <ul className="divide-y rounded-lg border">
                            {reviews.data.map((review) => (
                                <li key={review.id}>
                                    <Link
                                        href={edit({
                                            date: review.local_date,
                                            type: review.type,
                                        })}
                                        className="flex justify-between gap-3 p-3 text-sm hover:bg-accent"
                                    >
                                        <span>
                                            {formatDate(review.local_date, {
                                                weekday: 'short',
                                                month: 'short',
                                                day: 'numeric',
                                                year: 'numeric',
                                            })}{' '}
                                            · {label(review.type)}
                                        </span>
                                        <span className="text-muted-foreground">
                                            {[
                                                review.mood &&
                                                    `Mood ${review.mood}`,
                                                review.energy &&
                                                    `Energy ${review.energy}`,
                                                label(review.status),
                                            ]
                                                .filter(Boolean)
                                                .join(' · ')}
                                        </span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                    <div className="flex justify-between">
                        {reviews.prev_page_url ? (
                            <Link
                                href={reviews.prev_page_url}
                                className="text-sm underline"
                            >
                                Newer
                            </Link>
                        ) : (
                            <span />
                        )}
                        {reviews.next_page_url && (
                            <Link
                                href={reviews.next_page_url}
                                className="text-sm underline"
                            >
                                Older
                            </Link>
                        )}
                    </div>
                </Section>
            </Page>
        </>
    );
}

ReviewsIndex.layout = {
    breadcrumbs: [{ title: 'Daily review', href: index() }],
};
