import { Form } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useEffect, useState } from 'react';
import InboxController from '@/actions/App/Domains/Inbox/Http/Controllers/InboxController';
import { TextareaField } from '@/components/form-fields';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';

const OPEN_EVENT = 'quick-capture:open';

export const openQuickCapture = () =>
    window.dispatchEvent(new Event(OPEN_EVENT));

/** Rendered once in the app layout; open it with ⌘J or openQuickCapture(). */
export function QuickCapture() {
    const [open, setOpen] = useState(false);

    useEffect(() => {
        const show = () => setOpen(true);
        const onKeyDown = (event: KeyboardEvent) => {
            if (
                event.key.toLowerCase() === 'j' &&
                (event.metaKey || event.ctrlKey)
            ) {
                event.preventDefault();
                setOpen(true);
            }
        };

        window.addEventListener(OPEN_EVENT, show);
        window.addEventListener('keydown', onKeyDown);

        return () => {
            window.removeEventListener(OPEN_EVENT, show);
            window.removeEventListener('keydown', onKeyDown);
        };
    }, []);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogContent className="gap-3">
                <DialogTitle>Capture</DialogTitle>
                <DialogDescription>
                    Write it down now and sort it out later in your inbox.
                </DialogDescription>
                <Form
                    {...InboxController.store.form()}
                    options={{ preserveScroll: true, preserveState: true }}
                    onSuccess={() => setOpen(false)}
                    className="grid gap-3"
                >
                    {({ errors, processing, submit }) => (
                        <>
                            <TextareaField
                                label="What’s on your mind?"
                                name="raw_text"
                                autoFocus
                                required
                                maxLength={5000}
                                error={errors.raw_text}
                                onKeyDown={(event) => {
                                    if (
                                        event.key === 'Enter' &&
                                        (event.metaKey || event.ctrlKey)
                                    ) {
                                        event.preventDefault();
                                        submit();
                                    }
                                }}
                            />
                            <Button
                                disabled={processing}
                                data-test="capture-save-button"
                            >
                                Save to inbox
                            </Button>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

export function QuickCaptureButton() {
    return (
        <Button
            size="sm"
            onClick={openQuickCapture}
            data-test="quick-capture-button"
        >
            <Plus />
            <span>Capture</span>
            <kbd className="hidden text-xs sm:inline">⌘J</kbd>
        </Button>
    );
}
