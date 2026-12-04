import { useState } from 'react';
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
 * saves, so the dialog shuts on success and stays open to show errors otherwise. Long forms
 * scroll inside the dialog.
 */
export function FormDialog({
    trigger,
    title,
    description,
    className,
    children,
}: {
    trigger: ReactNode;
    title: string;
    description?: string;
    className?: string;
    children: (close: () => void) => ReactNode;
}) {
    const [open, setOpen] = useState(false);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>{trigger}</DialogTrigger>
            <DialogContent
                className={cn('max-h-[90dvh] overflow-y-auto', className)}
            >
                <DialogTitle>{title}</DialogTitle>
                {description ? (
                    <DialogDescription>{description}</DialogDescription>
                ) : (
                    <DialogDescription className="sr-only">
                        {title}
                    </DialogDescription>
                )}
                {children(() => setOpen(false))}
            </DialogContent>
        </Dialog>
    );
}
