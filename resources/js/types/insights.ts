export type InsightPoint = { date: string; value: number | null };

export type RatingInsight = {
    average: number | null;
    days_with_data: number;
    series: InsightPoint[];
};

export type Insights = {
    period: {
        from: string;
        to: string;
        days: number;
        tracked_days: number;
        grouping: 'day' | 'week';
    };
    mood?: RatingInsight;
    energy?: RatingInsight;
    stress?: RatingInsight;
    sleep?: { hours: RatingInsight; quality: RatingInsight };
    habits?: {
        done: number;
        expected: number;
        list: {
            id: number;
            name: string;
            done: number;
            expected: number;
            percent: number | null;
        }[];
    };
    tasks?: { completed: number; added: number; series: InsightPoint[] };
    recurring_overdue?: {
        list: { id: number; title: string; completed: number; late: number }[];
        overdue_now: { id: number; title: string; due_on: string }[];
    };
    life_areas?: {
        total_minutes: number;
        areas: {
            id: number | null;
            name: string;
            color: string | null;
            minutes: number;
        }[];
    };
};

export type InsightMetricOption = {
    key: string;
    label: string;
    enabled: boolean;
};
