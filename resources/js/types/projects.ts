export type ProjectStatus =
    | 'idea'
    | 'planned'
    | 'active'
    | 'on_hold'
    | 'completed'
    | 'archived';

export type ProjectCount = {
    done: number;
    total: number;
    percent: number | null;
};

export type ProjectSummary = {
    id: number;
    life_area_id: number | null;
    goal_id: number | null;
    title: string;
    objective: string | null;
    status: ProjectStatus;
    target_on: string | null;
    life_area: { id: number; name: string; color: string } | null;
    goal: { id: number; title: string } | null;
    milestones: ProjectCount;
    tasks: ProjectCount;
    next_action: {
        id: number;
        title: string;
        due_on: string | null;
        scheduled_on: string | null;
    } | null;
};

export type Project = ProjectSummary & {
    notes: string | null;
    completed_at: string | null;
};

export type ProjectMilestone = {
    id: number;
    title: string;
    due_on: string | null;
    completed_at: string | null;
};

export type ProjectResource = {
    id: number;
    title: string;
    url: string | null;
    notes: string | null;
};

export type ProjectHistoryEntry = {
    key: string;
    at: string;
    description: string;
    user: string | null;
};
