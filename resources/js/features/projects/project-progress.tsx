import type { ProjectCount } from '@/types';

/**
 * Milestones and tasks are shown separately on purpose: many finished tasks do not mean the project is near done.
 */
export function ProjectProgress({
    milestones,
    tasks,
}: {
    milestones: ProjectCount;
    tasks: ProjectCount;
}) {
    return (
        <span className="flex flex-wrap gap-x-3 text-xs text-muted-foreground">
            <span>
                Milestones:{' '}
                {milestones.total === 0
                    ? 'none'
                    : `${milestones.done}/${milestones.total} (${milestones.percent}%)`}
            </span>
            <span>
                Tasks:{' '}
                {tasks.total === 0
                    ? 'none'
                    : `${tasks.done}/${tasks.total} done (${tasks.percent}%)`}
            </span>
        </span>
    );
}
