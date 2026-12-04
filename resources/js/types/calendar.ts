export type CalendarEntry = {
    key: string;
    kind: 'event' | 'task' | 'birthday' | 'date' | 'holiday';
    id: number;
    occurrence: string | null;
    title: string;
    category: string | null;
    all_day: boolean;
    start_date: string;
    end_date: string;
    start_time: string | null;
    end_time: string | null;
    starts_at: string | null;
    ends_at: string | null;
    color: string | null;
    calendar: string | null;
    location: string | null;
    notes: string | null;
    people: string[];
};

export type CalendarSummary = {
    id: number;
    name: string;
    color: string;
    timezone?: string;
    events_count?: number;
};

export type CalendarEventForm = {
    id: number;
    calendar_id: number;
    title: string;
    all_day: boolean;
    timezone: string;
    location: string | null;
    notes: string | null;
    category: string;
    color: string | null;
    start_date: string;
    end_date: string;
    start_time: string | null;
    end_time: string | null;
    family_member_ids: number[];
    repeat: string | null;
    repeat_interval: number | null;
    repeat_weekdays: number[];
    repeat_until: string | null;
    repeat_count: number | null;
};
