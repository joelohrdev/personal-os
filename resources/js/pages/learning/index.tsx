import { Form, Head, Link } from '@inertiajs/react';
import LearningController from '@/actions/App/Domains/Journal/Http/Controllers/LearningController';
import { EmptyState, Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { LearningFields } from '@/features/journal/learning-fields';
import { TagList } from '@/features/journal/tag-list';
import { label } from '@/lib/format';
import { index, show } from '@/routes/learning';
import type {
    LearningItemSummary,
    LearningKind,
    LearningStatus,
    Paginated,
} from '@/types';

type Props = {
    filters: { search: string; tag: string; kind: string; status: string };
    kinds: LearningKind[];
    statuses: LearningStatus[];
    tags: string[];
    items: Paginated<LearningItemSummary>;
    lifeAreas: { id: number; name: string }[];
};

const filterClass =
    'h-9 rounded-md border border-input bg-background px-3 text-sm';

export default function LearningIndex({
    filters,
    kinds,
    statuses,
    tags,
    items,
    lifeAreas,
}: Props) {
    const filtering = Object.values(filters).some((value) => value !== '');

    return (
        <>
            <Head title="Learning" />
            <Page
                title="Learning"
                description="Notes, bookmarks, books and courses. Private to you."
            >
                <Form
                    action={index()}
                    method="get"
                    className="flex flex-wrap gap-2"
                >
                    <Input
                        name="search"
                        defaultValue={filters.search}
                        aria-label="Search learning notes"
                        placeholder="Search notes and links…"
                        className="min-w-48 flex-1"
                    />
                    <select
                        name="status"
                        defaultValue={filters.status}
                        aria-label="Status"
                        className={filterClass}
                    >
                        <option value="">Any status</option>
                        {statuses.map((status) => (
                            <option key={status} value={status}>
                                {label(status)}
                            </option>
                        ))}
                    </select>
                    <select
                        name="kind"
                        defaultValue={filters.kind}
                        aria-label="Kind"
                        className={filterClass}
                    >
                        <option value="">All kinds</option>
                        {kinds.map((kind) => (
                            <option key={kind} value={kind}>
                                {label(kind)}
                            </option>
                        ))}
                    </select>
                    <select
                        name="tag"
                        defaultValue={filters.tag}
                        aria-label="Tag"
                        className={filterClass}
                    >
                        <option value="">All tags</option>
                        {tags.map((tag) => (
                            <option key={tag} value={tag}>
                                #{tag}
                            </option>
                        ))}
                    </select>
                    <Button variant="secondary">Filter</Button>
                    {filtering && (
                        <Button variant="ghost" asChild>
                            <Link href={index()}>Clear</Link>
                        </Button>
                    )}
                </Form>

                {items.data.length === 0 ? (
                    <EmptyState>
                        {filtering ? 'Nothing matches.' : 'Nothing saved yet.'}
                    </EmptyState>
                ) : (
                    <ul className="divide-y rounded-lg border">
                        {items.data.map((item) => (
                            <li key={item.id} className="space-y-1 p-3">
                                <div className="flex flex-wrap items-baseline justify-between gap-2">
                                    <Link
                                        href={show(item.id)}
                                        className="font-medium underline-offset-4 hover:underline"
                                    >
                                        {item.title}
                                    </Link>
                                    <span className="text-xs text-muted-foreground">
                                        {label(item.kind)} ·{' '}
                                        {label(item.status)}
                                    </span>
                                </div>
                                {item.url && (
                                    <a
                                        href={item.url}
                                        target="_blank"
                                        rel="noopener noreferrer nofollow"
                                        className="block truncate text-xs text-muted-foreground underline"
                                    >
                                        {item.url}
                                    </a>
                                )}
                                {item.excerpt && (
                                    <p className="text-sm text-muted-foreground">
                                        {item.excerpt}
                                    </p>
                                )}
                                <TagList
                                    tags={item.tags}
                                    hrefFor={(tag) => index({ query: { tag } })}
                                />
                            </li>
                        ))}
                    </ul>
                )}
                <div className="flex justify-between">
                    {items.prev_page_url ? (
                        <Link
                            href={items.prev_page_url}
                            className="text-sm underline"
                        >
                            Previous
                        </Link>
                    ) : (
                        <span />
                    )}
                    {items.next_page_url && (
                        <Link
                            href={items.next_page_url}
                            className="text-sm underline"
                        >
                            More
                        </Link>
                    )}
                </div>

                <Section title="Add">
                    <Form
                        {...LearningController.store.form()}
                        resetOnSuccess
                        options={{ preserveScroll: true }}
                        className="space-y-4"
                    >
                        {({ errors, processing }) => (
                            <>
                                <LearningFields
                                    kinds={kinds}
                                    statuses={statuses}
                                    lifeAreas={lifeAreas}
                                    errors={errors}
                                />
                                <Button disabled={processing}>Save</Button>
                            </>
                        )}
                    </Form>
                </Section>
            </Page>
        </>
    );
}

LearningIndex.layout = { breadcrumbs: [{ title: 'Learning', href: index() }] };
