import { router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import type { ReactNode } from 'react';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { cn } from '@/lib/utils';

/**
 * A button that opens a form in a dialog. The form gets a `close` callback to call once it
 * saves. The dialog gets out of the way the moment the form is sent, without waiting on the
 * server; if the save fails it comes back with what was typed and the errors. Long forms
 * scroll inside the dialog.
 */
export function FormDialog({
    trigger,
    open: openFromParent,
    onOpenChange,
    title,
    description,
    className,
    children,
}: {
    /** Left out when the parent opens it through `open` instead. */
    trigger?: ReactNode;
    open?: boolean;
    onOpenChange?: (open: boolean) => void;
    title: string;
    description?: string;
    className?: string;
    children: (close: () => void) => ReactNode;
}) {
    const [ownOpen, setOwnOpen] = useState(false);
    const [saving, setSaving] = useState(false);
    const isOpen = useRef(false);
    const open = openFromParent ?? ownOpen;

    const changeOpen = (next: boolean) => {
        isOpen.current = next;
        setOwnOpen(next);
        onOpenChange?.(next);

        if (next) {
            setSaving(false);
        }
    };

    useEffect(() => {
        if (openFromParent === undefined) {
            return;
        }

        isOpen.current = openFromParent;

        if (openFromParent) {
            setSaving(false);
        }
    }, [openFromParent]);

    useEffect(() => {
        if (!saving) {
            return;
        }

        // A form's own submission is a regular visit; background saves elsewhere are async.
        // If the form didn't close itself on success by the time it finishes, show it again.
        return router.on('finish', (event) => {
            if (!event.detail.visit.async && isOpen.current) {
                setSaving(false);
            }
        });
    }, [saving]);

    return (
        <Dialog open={open} onOpenChange={changeOpen}>
            {trigger && <DialogTrigger asChild>{trigger}</DialogTrigger>}
            <DialogContent
                className={cn(
                    'max-h-[90dvh] overflow-y-auto',
                    saving &&
                        'pointer-events-none invisible animate-none! opacity-0! transition-none!',
                    className,
                )}
                overlayClassName={cn(
                    saving &&
                        'invisible animate-none! opacity-0! transition-none!',
                )}
                aria-busy={saving}
                onSubmitCapture={() => setSaving(true)}
            >
                <DialogTitle>{title}</DialogTitle>
                {description ? (
                    <DialogDescription>{description}</DialogDescription>
                ) : (
                    <DialogDescription className="sr-only">
                        {title}
                    </DialogDescription>
                )}
                {children(() => changeOpen(false))}
            </DialogContent>
        </Dialog>
    );
}
