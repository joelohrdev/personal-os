import { Form, Head, Link } from '@inertiajs/react';
import { Upload } from 'lucide-react';
import { FormDialog } from '@/components/form-dialog';
import { EmptyState, Page } from '@/components/page';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { SelectControl } from '@/components/select-control';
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
                actions={
                    canManage && (
                        <FormDialog
                            title="Upload a document"
                            className="sm:max-w-2xl"
                            trigger={
                                <Button size="sm">
                                    <Upload aria-hidden />
                                    Upload
                                </Button>
                            }
                        >
                            {(close) => (
                                <UploadDocumentForm
                                    categories={categories}
                                    assets={assets}
                                    members={members}
                                    onSuccess={close}
                                    inDialog
                                />
                            )}
                        </FormDialog>
                    )
                }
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
                    <SelectControl
                        name="category"
                        defaultValue={filters.category}
                        aria-label="Category"
                        placeholder="All categories"
                        options={categories.map((category) => ({
                            value: category,
                            label: label(category),
                        }))}
                        className="w-44"
                    />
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
            </Page>
        </>
    );
}

DocumentsIndex.layout = {
    breadcrumbs: [{ title: 'Documents', href: index() }],
};
