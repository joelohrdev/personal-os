import { Form, Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import LearningController from '@/actions/App/Domains/Journal/Http/Controllers/LearningController';
import { FormDialog } from '@/components/form-dialog';
import { EmptyState, Page } from '@/components/page';
import { Button } from '@/components/ui/button';
import { DialogFooter } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { SelectControl } from '@/components/select-control';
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
                actions={
                    <FormDialog
                        title="Add to learning"
                        description="A note, bookmark, book or course."
                        className="sm:max-w-2xl"
                        trigger={
                            <Button size="sm">
                                <Plus aria-hidden />
                                Add
                            </Button>
                        }
                    >
                        {(close) => (
                            <Form
                                {...LearningController.store.form()}
                                resetOnSuccess
                                options={{ preserveScroll: true }}
                                onSuccess={close}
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
                    <SelectControl
                        name="status"
                        defaultValue={filters.status}
                        aria-label="Status"
                        placeholder="Any status"
                        options={statuses.map((status) => ({
                            value: status,
                            label: label(status),
                        }))}
                        className="w-40"
                    />
                    <SelectControl
                        name="kind"
                        defaultValue={filters.kind}
                        aria-label="Kind"
                        placeholder="All kinds"
                        options={kinds.map((kind) => ({
                            value: kind,
                            label: label(kind),
                        }))}
                        className="w-40"
                    />
                    <SelectControl
                        name="tag"
                        defaultValue={filters.tag}
                        aria-label="Tag"
                        placeholder="All tags"
                        options={tags.map((tag) => ({
                            value: tag,
                            label: `#${tag}`,
                        }))}
                        className="w-40"
                    />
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
                    <ul className="divide-y surface">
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
            </Page>
        </>
    );
}

LearningIndex.layout = { breadcrumbs: [{ title: 'Learning', href: index() }] };
