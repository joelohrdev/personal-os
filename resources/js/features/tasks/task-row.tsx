import { Link, router } from '@inertiajs/react';
import { Checkbox } from '@/components/ui/checkbox';
import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import { complete, reopen, show } from '@/routes/tasks';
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
    const done = task.status === 'completed';

    return (
        <li className="flex items-center gap-3 p-3">
            <Checkbox
                checked={done}
                disabled={!canManage}
                aria-label={
                    done ? `Reopen ${task.title}` : `Complete ${task.title}`
                }
                onCheckedChange={() =>
                    done
                        ? router.delete(reopen.url(task.id), {
                              preserveScroll: true,
                          })
                        : router.post(
                              complete.url(task.id),
                              { occurrence: task.due_on },
                              { preserveScroll: true },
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
                        done && 'text-muted-foreground line-through',
                    )}
                >
                    {task.title}
                </span>
                <span className="flex flex-wrap gap-x-2 text-xs text-muted-foreground">
                    {task.priority === 'high' && <span>High priority</span>}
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
        </li>
    );
}
