import { Form } from '@inertiajs/react';
import DocumentController from '@/actions/App/Domains/Documents/Http/Controllers/DocumentController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { DocumentFields } from '@/features/documents/document-fields';
import type { DocumentCategory } from '@/types';

export function UploadDocumentForm({
    categories,
    assets,
    members,
    fixedAssetId,
    fixedMemberId,
    defaultCategory,
}: {
    categories: DocumentCategory[];
    assets?: { id: number; name: string }[];
    members?: { id: number; name: string }[];
    fixedAssetId?: number;
    fixedMemberId?: number;
    defaultCategory?: DocumentCategory;
}) {
    return (
        <Form
            {...DocumentController.store.form()}
            resetOnSuccess
            options={{ preserveScroll: true }}
            className="space-y-3"
        >
            {({ errors, processing }) => (
                <>
                    <div className="grid gap-1.5">
                        <input
                            type="file"
                            name="file"
                            required
                            aria-label="File"
                            accept=".pdf,.jpg,.jpeg,.png,.webp,.heic,.docx,.xlsx,.txt"
                            className="text-sm"
                        />
                        <InputError message={errors.file} />
                        <p className="text-xs text-muted-foreground">
                            PDF, photo, Word, Excel or text, up to 10 MB. Files
                            are stored privately and only ever downloaded, never
                            opened in the app.
                        </p>
                    </div>
                    <DocumentFields
                        categories={categories}
                        assets={assets}
                        members={members}
                        fixedAssetId={fixedAssetId}
                        fixedMemberId={fixedMemberId}
                        defaultCategory={defaultCategory}
                        errors={errors}
                    />
                    <Button disabled={processing}>Upload</Button>
                </>
            )}
        </Form>
    );
}
