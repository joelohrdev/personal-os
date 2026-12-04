import { Form } from '@inertiajs/react';
import DocumentController from '@/actions/App/Domains/Documents/Http/Controllers/DocumentController';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { DialogFooter } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { DocumentFields } from '@/features/documents/document-fields';
import type { DocumentCategory } from '@/types';

export function UploadDocumentForm({
    categories,
    assets,
    members,
    fixedAssetId,
    fixedMemberId,
    defaultCategory,
    onSuccess,
    inDialog = false,
}: {
    categories: DocumentCategory[];
    assets?: { id: number; name: string }[];
    members?: { id: number; name: string }[];
    fixedAssetId?: number;
    fixedMemberId?: number;
    defaultCategory?: DocumentCategory;
    /** Called once the upload saves, for example to close the dialog it sits in. */
    onSuccess?: () => void;
    /** Put the submit button in a dialog footer. */
    inDialog?: boolean;
}) {
    return (
        <Form
            {...DocumentController.store.form()}
            resetOnSuccess
            options={{ preserveScroll: true }}
            onSuccess={onSuccess}
            className={inDialog ? 'space-y-4' : 'space-y-3'}
        >
            {({ errors, processing }) => (
                <>
                    <div className="grid gap-1.5">
                        <Input
                            type="file"
                            name="file"
                            required
                            aria-label="File"
                            accept=".pdf,.jpg,.jpeg,.png,.webp,.heic,.docx,.xlsx,.txt"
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
                    {inDialog ? (
                        <DialogFooter>
                            <Button disabled={processing}>Upload</Button>
                        </DialogFooter>
                    ) : (
                        <Button disabled={processing}>Upload</Button>
                    )}
                </>
            )}
        </Form>
    );
}
