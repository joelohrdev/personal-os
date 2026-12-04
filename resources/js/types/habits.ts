export type HabitSchedule = 'daily' | 'weekdays' | 'weekly';

export type HabitDay = {
    date: string;
    scheduled: boolean;
    value: string | null;
    done: boolean;
};

export type HabitStats = {
    today: HabitDay;
    week: { done: number; target: number } | null;
    streak: number;
    adherence: number | null;
    days: HabitDay[];
};

export type Habit = {
    id: number;
    life_area_id: number | null;
    goal_id: number | null;
    name: string;
    description: string | null;
    schedule: HabitSchedule;
    weekdays: number[];
    times_per_week: number | null;
    target: string;
    unit: string | null;
    tracks_reading: boolean;
    starts_on: string;
    archived_at: string | null;
    life_area?: { id: number; name: string; color: string } | null;
    goal?: { id: number; title: string } | null;
    stats: HabitStats;
};

export type TodayHabit = Pick<
    Habit,
    | 'id'
    | 'name'
    | 'schedule'
    | 'target'
    | 'unit'
    | 'times_per_week'
    | 'tracks_reading'
> & {
    today: HabitDay;
    week: HabitStats['week'];
    streak: number;
};
