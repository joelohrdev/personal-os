import { Form, Head, Link } from '@inertiajs/react';
import { EmptyState, Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { DocumentList } from '@/features/documents/document-list';
import { UploadDocumentForm } from '@/features/documents/upload-form';
import { label } from '@/lib/format';
import { index } from '@/routes/documents';
import type { DocumentCategory, Paginated, StoredDocument } from '@/types';

type Props = {
    today: string;
    filters: { search: string; category: string; expiring: boolean };
    documents: Paginated<StoredDocument>;
    expiringCount: number;
    categories: DocumentCategory[];
    assets: { id: number; name: string }[];
    members: { id: number; name: string }[];
    canManage: boolean;
};

export default function DocumentsIndex({
    today,
    filters,
    documents,
    expiringCount,
    categories,
    assets,
    members,
    canManage,
}: Props) {
    const filtering =
        filters.search !== '' || filters.category !== '' || filters.expiring;

    return (
        <>
            <Head title="Documents" />
            <Page
                title="Documents"
                description="Passports, policies, school forms and receipts, with reminders before they expire."
            >
                {expiringCount > 0 && !filters.expiring && (
                    <Link
                        href={index({ query: { expiring: 1 } })}
                        className="rounded-lg border border-amber-500/50 bg-amber-500/10 p-3 text-sm"
                    >
                        {expiringCount} document
                        {expiringCount === 1 ? '' : 's'} expired or expiring in
                        the next 60 days.
                    </Link>
                )}

                <Form
                    action={index()}
                    method="get"
                    className="flex flex-wrap gap-2"
                >
                    <Input
                        name="search"
                        defaultValue={filters.search}
                        aria-label="Search documents"
                        placeholder="Search by title or file name…"
                        className="min-w-48 flex-1"
                    />
                    <select
                        name="category"
                        defaultValue={filters.category}
                        aria-label="Category"
                        className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                    >
                        <option value="">All categories</option>
                        {categories.map((category) => (
                            <option key={category} value={category}>
                                {label(category)}
                            </option>
                        ))}
                    </select>
                    {filters.expiring && (
                        <input type="hidden" name="expiring" value="1" />
                    )}
                    <Button variant="secondary">Search</Button>
                    {filtering && (
                        <Button variant="ghost" asChild>
                            <Link href={index()}>Clear</Link>
                        </Button>
                    )}
                </Form>

                {documents.data.length === 0 ? (
                    <EmptyState>
                        {filtering
                            ? 'No documents match.'
                            : 'No documents yet.'}
                    </EmptyState>
                ) : (
                    <DocumentList documents={documents.data} today={today} />
                )}
                <div className="flex justify-between">
                    {documents.prev_page_url ? (
                        <Link
                            href={documents.prev_page_url}
                            className="text-sm underline"
                        >
                            Previous
                        </Link>
                    ) : (
                        <span />
                    )}
                    {documents.next_page_url && (
                        <Link
                            href={documents.next_page_url}
                            className="text-sm underline"
                        >
                            More
                        </Link>
                    )}
                </div>

                {canManage && (
                    <Section title="Upload">
                        <UploadDocumentForm
                            categories={categories}
                            assets={assets}
                            members={members}
                        />
                    </Section>
                )}
            </Page>
        </>
    );
}

DocumentsIndex.layout = {
    breadcrumbs: [{ title: 'Documents', href: index() }],
};
