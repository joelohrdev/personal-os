export type Task = {
    id: number;
    parent_id: number | null;
    event_id: number | null;
    assignee_family_member_id: number | null;
    life_area_id?: number | null;
    goal_id?: number | null;
    project_id?: number | null;
    title: string;
    description: string | null;
    status: string;
    priority: string;
    due_on: string | null;
    scheduled_on: string | null;
    estimated_minutes: number | null;
    assignee?: { id: number; name: string; color: string } | null;
    tags?: { id: number; name: string }[];
    parent?: { id: number; title: string } | null;
    subtasks?: { id: number; title: string; status: string }[];
};

export type Paginated<T> = {
    data: T[];
    prev_page_url: string | null;
    next_page_url: string | null;
};
