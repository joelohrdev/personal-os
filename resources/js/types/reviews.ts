import type { CalendarEntry } from './calendar';
import type { UpcomingDate } from './family';
import type { Task } from './tasks';

export type ReviewType = 'morning' | 'evening';

export type DailyReview = {
    id: number;
    local_date: string;
    type: ReviewType;
    status: 'draft' | 'completed';
    mood: number | null;
    energy: number | null;
    stress: number | null;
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

export type WeeklyReview = {
    id: number;
    week_start: string;
    status: 'draft' | 'completed';
    answers: Record<string, string>;
    priorities: number[];
    summary_saved_at: string | null;
    completed_at: string | null;
};

export type WeeklySummary = {
    period: {
        from: string;
        to: string;
        next_from: string;
        next_to: string;
        tracked_days: number;
    };
    tasks: {
        completed: number;
        completed_list: { id: number; title: string; date: string }[];
        added: number;
        overdue: Task[];
        waiting: Task[];
        next_week: Task[];
    };
    inbox: { captured: number; unprocessed: number };
    calendar: { past: CalendarEntry[]; upcoming: CalendarEntry[] };
    priorities: { set: number; completed: number; days: number };
    reviews: {
        morning: number;
        evening: number;
        mood: number | null;
        energy: number | null;
    };
    family: { dates: UpcomingDate[] };
    maintenance: { id: number; title: string; due_on: string | null }[];
    goals: { updates: number };
    habits?: { id: number; name: string; done: number; expected: number }[];
    projects: {
        id: number;
        title: string;
        next_action: string | null;
        tasks_percent: number | null;
    }[];
};
