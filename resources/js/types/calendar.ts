export type CalendarEntry = {
    key: string;
    kind: 'event' | 'task';
    id: number;
    title: string;
    all_day: boolean;
    start_date: string;
    end_date: string;
    start_time: string | null;
    end_time: string | null;
    color: string | null;
    calendar: string | null;
    location: string | null;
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
    start_date: string;
    end_date: string;
    start_time: string | null;
    end_time: string | null;
    family_member_ids: number[];
};
