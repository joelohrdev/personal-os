import { Link } from '@inertiajs/react';
import { Checkbox } from '@/components/ui/checkbox';
import {
    ImportantToggle,
    isImportant,
} from '@/features/tasks/important-toggle';
import { useInstant } from '@/hooks/use-instant';
import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import { complete, reopen, show, update } from '@/routes/tasks';
import type { Task } from '@/types';

export function TaskRow({
    task,
    today,
    canManage,
}: {
    task: Task;
    today: string;
    canManage: boolean;
}) {
    const [shown, save] = useInstant(task);
    const done = shown.status === 'completed';
    const important = isImportant(shown);
    const standsOut = important && !done;

    return (
        <li
            className={cn(
                'flex items-center gap-3 p-3',
                standsOut &&
                    'bg-amber-500/8 shadow-[inset_3px_0_0_var(--color-amber-500)]',
            )}
        >
            <Checkbox
                checked={done}
                disabled={!canManage}
                aria-label={
                    done ? `Reopen ${task.title}` : `Complete ${task.title}`
                }
                onCheckedChange={() =>
                    done
                        ? save(
                              { status: 'next' },
                              'delete',
                              reopen.url(task.id),
                          )
                        : save(
                              { status: 'completed' },
                              'post',
                              complete.url(task.id),
                              { occurrence: task.due_on },
                          )
                }
            />
            <Link
                href={show(task.id)}
                className="min-w-0 flex-1 hover:underline"
            >
                <span
                    className={cn(
                        'block truncate text-sm',
                        standsOut && 'font-semibold',
                        done && 'text-muted-foreground line-through',
                    )}
                >
                    {task.title}
                </span>
                <span className="flex flex-wrap gap-x-2 text-xs text-muted-foreground">
                    {standsOut && (
                        <span className="font-medium text-amber-600 dark:text-amber-400">
                            Important
                        </span>
                    )}
                    {task.due_on && (
                        <span
                            className={cn(
                                !done &&
                                    task.due_on < today &&
                                    'text-destructive-foreground',
                            )}
                        >
                            Due {formatDate(task.due_on)}
                        </span>
                    )}
                    {task.scheduled_on && (
                        <span>Planned {formatDate(task.scheduled_on)}</span>
                    )}
                    {task.assignee && <span>{task.assignee.name}</span>}
                    {task.tags?.map((tag) => (
                        <span key={tag.id}>#{tag.name}</span>
                    ))}
                </span>
            </Link>
            <ImportantToggle
                title={task.title}
                important={important}
                disabled={!canManage}
                onToggle={() =>
                    save(
                        { priority: important ? 'normal' : 'high' },
                        'patch',
                        update.url(task.id),
                        { priority: important ? 'normal' : 'high' },
                    )
                }
            />
        </li>
    );
}
