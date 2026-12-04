import { Form, Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import JournalController from '@/actions/App/Domains/Journal/Http/Controllers/JournalController';
import { FormDialog } from '@/components/form-dialog';
import { EmptyState, Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { DialogFooter } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { SelectControl } from '@/components/select-control';
import { JournalFields } from '@/features/journal/journal-fields';
import { TagList } from '@/features/journal/tag-list';
import { formatDate, label } from '@/lib/format';
import { index, show } from '@/routes/journal';
import type { JournalEntryKind, JournalEntrySummary, Paginated } from '@/types';

type Props = {
    today: string;
    filters: { search: string; tag: string; kind: string };
    kinds: JournalEntryKind[];
    tags: string[];
    entries: Paginated<JournalEntrySummary>;
    onThisDay: JournalEntrySummary[];
    lifeAreas: { id: number; name: string }[];
};

const byTag = (tag: string) => index({ query: { tag } });

function EntryRow({ entry }: { entry: JournalEntrySummary }) {
    return (
        <li className="space-y-1 p-3">
            <div className="flex flex-wrap items-baseline justify-between gap-2">
                <Link
                    href={show(entry.id)}
                    className="font-medium underline-offset-4 hover:underline"
                >
                    {entry.title ??
                        formatDate(entry.local_date, {
                            weekday: 'long',
                            month: 'long',
                            day: 'numeric',
                        })}
                </Link>
                <span className="text-xs text-muted-foreground">
                    {formatDate(entry.local_date, {
                        month: 'short',
                        day: 'numeric',
                        year: 'numeric',
                    })}
                    {entry.kind === 'memory' && ' · Memory'}
                </span>
            </div>
            <p className="text-sm text-muted-foreground">{entry.excerpt}</p>
            <TagList tags={entry.tags} hrefFor={byTag} />
        </li>
    );
}

export default function JournalIndex({
    today,
    filters,
    kinds,
    tags,
    entries,
    onThisDay,
    lifeAreas,
}: Props) {
    const filtering =
        filters.search !== '' || filters.tag !== '' || filters.kind !== '';

    return (
        <>
            <Head title="Journal" />
            <Page
                title="Journal"
                description="Entries and memories. Private to you."
                actions={
                    <FormDialog
                        title="New entry"
                        className="sm:max-w-2xl"
                        trigger={
                            <Button size="sm">
                                <Plus aria-hidden />
                                New entry
                            </Button>
                        }
                    >
                        {(close) => (
                            <Form
                                {...JournalController.store.form()}
                                onSuccess={close}
                                className="space-y-4"
                            >
                                {({ errors, processing }) => (
                                    <>
                                        <JournalFields
                                            today={today}
                                            kinds={kinds}
                                            lifeAreas={lifeAreas}
                                            errors={errors}
                                        />
                                        <DialogFooter>
                                            <Button disabled={processing}>
                                                Save entry
                                            </Button>
                                        </DialogFooter>
                                    </>
                                )}
                            </Form>
                        )}
                    </FormDialog>
                }
            >
                {onThisDay.length > 0 && (
                    <Section title="On this day">
                        <ul className="divide-y surface">
                            {onThisDay.map((entry) => (
                                <EntryRow key={entry.id} entry={entry} />
                            ))}
                        </ul>
                    </Section>
                )}

                <Section title="Entries">
                    <Form
                        action={index()}
                        method="get"
                        className="flex flex-wrap gap-2"
                    >
                        <Input
                            name="search"
                            defaultValue={filters.search}
                            aria-label="Search the journal"
                            placeholder="Search the journal…"
                            className="min-w-48 flex-1"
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
                        <Button variant="secondary">Search</Button>
                        {filtering && (
                            <Button variant="ghost" asChild>
                                <Link href={index()}>Clear</Link>
                            </Button>
                        )}
                    </Form>
                    {entries.data.length === 0 ? (
                        <EmptyState>
                            {filtering
                                ? 'No entries match.'
                                : 'Nothing written yet.'}
                        </EmptyState>
                    ) : (
                        <ul className="divide-y surface">
                            {entries.data.map((entry) => (
                                <EntryRow key={entry.id} entry={entry} />
                            ))}
                        </ul>
                    )}
                    <div className="flex justify-between">
                        {entries.prev_page_url ? (
                            <Link
                                href={entries.prev_page_url}
                                className="text-sm underline"
                            >
                                Newer
                            </Link>
                        ) : (
                            <span />
                        )}
                        {entries.next_page_url && (
                            <Link
                                href={entries.next_page_url}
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

JournalIndex.layout = { breadcrumbs: [{ title: 'Journal', href: index() }] };
