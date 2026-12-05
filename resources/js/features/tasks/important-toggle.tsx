import { Star } from 'lucide-react';
import { cn } from '@/lib/utils';
import type { Task } from '@/types';

/**
 * Whether a task is marked important. Important is the task's high priority.
 */
export function isImportant(task: Pick<Task, 'priority'>): boolean {
    return task.priority === 'high';
}

/**
 * A star that marks a task important, or back to normal priority. The row that shows it keeps
 * the value, so the row can stand out the moment the star is pressed.
 */
export function ImportantToggle({
    title,
    important,
    onToggle,
    disabled = false,
    className,
}: {
    title: string;
    important: boolean;
    onToggle: () => void;
    disabled?: boolean;
    className?: string;
}) {
    return (
        <button
            type="button"
            disabled={disabled}
            aria-pressed={important}
            aria-label={
                important
                    ? `Unmark ${title} as important`
                    : `Mark ${title} as important`
            }
            title={important ? 'Important' : 'Mark as important'}
            onClick={onToggle}
            className={cn(
                'inline-flex size-7 shrink-0 items-center justify-center rounded-md transition-colors hover:bg-accent disabled:pointer-events-none',
                important
                    ? 'text-amber-500'
                    : 'text-muted-foreground/50 hover:text-muted-foreground',
                disabled && !important && 'invisible',
                className,
            )}
        >
            <Star
                aria-hidden
                className={cn('size-4', important && 'fill-current')}
            />
        </button>
    );
}
