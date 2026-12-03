export type LifeArea = {
    id: number;
    name: string;
    color: string;
    position?: number;
    archived_at?: string | null;
    goals_count?: number;
    open_goals_count?: number;
};

export type GoalLevel = 'vision' | 'annual' | 'quarter';

export type GoalSummary = {
    id: number;
    life_area_id: number | null;
    parent_id: number | null;
    level: GoalLevel;
    title: string;
    status: string;
    progress_mode: string;
    due_on: string | null;
    current_value: string | null;
    target_value: string | null;
    unit: string | null;
    percent: number | null;
};

export type Goal = GoalSummary & {
    description: string | null;
    start_on: string | null;
    start_value: string | null;
    progress: number | null;
    life_area: Pick<LifeArea, 'id' | 'name' | 'color'> | null;
    parent: { id: number; title: string; level: GoalLevel } | null;
};

export type GoalMilestone = {
    id: number;
    title: string;
    due_on: string | null;
    completed_at: string | null;
};

export type GoalUpdate = {
    id: number;
    value: string | null;
    progress: number | null;
    status: string | null;
    note: string | null;
    recorded_at: string;
    user: { id: number; name: string } | null;
};

export type GoalFormOptions = {
    levels: { value: GoalLevel; label: string; parent: GoalLevel | null }[];
    statuses: string[];
    progressModes: string[];
    lifeAreas: Pick<LifeArea, 'id' | 'name' | 'color'>[];
    parentChoices: { id: number; title: string; level: GoalLevel }[];
};
