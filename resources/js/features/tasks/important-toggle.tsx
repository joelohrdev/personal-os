import { router } from '@inertiajs/react';
import { Star } from 'lucide-react';
import { cn } from '@/lib/utils';
import { update } from '@/routes/tasks';
import type { Task } from '@/types';

/**
 * Whether a task is marked important. Important is the task's high priority.
 */
export function isImportant(task: Pick<Task, 'priority'>): boolean {
    return task.priority === 'high';
}

/**
 * A star that marks a task important, or back to normal priority.
 */
export function ImportantToggle({
    task,
    disabled = false,
    className,
}: {
    task: Pick<Task, 'id' | 'title' | 'priority'>;
    disabled?: boolean;
    className?: string;
}) {
    const important = isImportant(task);

    return (
        <button
            type="button"
            disabled={disabled}
            aria-pressed={important}
            aria-label={
                important
                    ? `Unmark ${task.title} as important`
                    : `Mark ${task.title} as important`
            }
            title={important ? 'Important' : 'Mark as important'}
            onClick={() =>
                router.patch(
                    update.url(task.id),
                    { priority: important ? 'normal' : 'high' },
                    { preserveScroll: true },
                )
            }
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
