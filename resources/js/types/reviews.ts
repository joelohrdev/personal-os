import type { Task } from './tasks';

export type ReviewType = 'morning' | 'evening';

export type DailyReview = {
    id: number;
    local_date: string;
    type: ReviewType;
    status: 'draft' | 'completed';
    mood: number | null;
    energy: number | null;
    sleep_quality: number | null;
    sleep_hours: string | null;
    answers: Record<string, string>;
    completed_at: string | null;
};

export type DailyPriority = {
    id: number;
    position: number;
    task_id: number;
    task: Task;
};
