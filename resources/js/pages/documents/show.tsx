import { Form, Head, Link } from '@inertiajs/react';
import DocumentController from '@/actions/App/Domains/Documents/Http/Controllers/DocumentController';
import { DeleteButton } from '@/components/delete-button';
import { Page, Section } from '@/components/page';
import { Button } from '@/components/ui/button';
import { DocumentFields } from '@/features/documents/document-fields';
import { fileSize } from '@/features/documents/document-list';
import { formatDate, label } from '@/lib/format';
import { show as showAsset } from '@/routes/assets';
import { destroy, download, index } from '@/routes/documents';
import { show as showMember } from '@/routes/family';
import type { DocumentCategory, StoredDocument } from '@/types';

type Props = {
    document: StoredDocument;
    categories: DocumentCategory[];
    assets: { id: number; name: string }[];
    members: { id: number; name: string }[];
    canManage: boolean;
};

export default function DocumentShow({
    document,
    categories,
    assets,
    members,
    canManage,
}: Props) {
    return (
        <>
            <Head title={document.title} />
            <Page
                title={document.title}
                description={[
                    label(document.category),
                    document.is_private ? 'Private' : null,
                    document.expires_on
                        ? `Expires ${formatDate(document.expires_on, { month: 'long', day: 'numeric', year: 'numeric' })}`
                        : null,
                ]
                    .filter(Boolean)
                    .join(' · ')}
                actions={
                    <div className="flex gap-2">
                        <Button asChild variant="outline" size="sm">
                            <a href={download.url(document.id)}>Download</a>
                        </Button>
                        {canManage && (
                            <DeleteButton
                                href={destroy(document.id)}
                                title={`Delete ${document.title}?`}
                                description="The file is removed for good."
                            />
                        )}
                    </div>
                }
            >
                <p className="text-sm text-muted-foreground">
                    {document.original_name} · {fileSize(document.size)}
                    {document.family_member && (
                        <>
                            {' · '}
                            <Link
                                href={showMember(document.family_member.id)}
                                className="underline"
                            >
                                {document.family_member.name}
                            </Link>
                        </>
                    )}
                    {document.asset && (
                        <>
                            {' · '}
                            <Link
                                href={showAsset(document.asset.id)}
                                className="underline"
                            >
                                {document.asset.name}
                            </Link>
                        </>
                    )}
                </p>

                {canManage && (
                    <Section title="Details">
                        <Form
                            key={document.id}
                            {...DocumentController.update.form(document.id)}
                            options={{ preserveScroll: true }}
                            className="space-y-3"
                        >
                            {({ errors, processing }) => (
                                <>
                                    <DocumentFields
                                        document={document}
                                        categories={categories}
                                        assets={assets}
                                        members={members}
                                        errors={errors}
                                    />
                                    <Button disabled={processing}>Save</Button>
                                </>
                            )}
                        </Form>
                    </Section>
                )}
            </Page>
        </>
    );
}

DocumentShow.layout = { breadcrumbs: [{ title: 'Documents', href: index() }] };
