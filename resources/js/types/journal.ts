export type JournalEntryKind = 'entry' | 'memory';

export type LearningKind =
    | 'note'
    | 'bookmark'
    | 'article'
    | 'book'
    | 'course'
    | 'video';

export type LearningStatus = 'to_explore' | 'in_progress' | 'done';

export type JournalEntrySummary = {
    id: number;
    kind: JournalEntryKind;
    local_date: string;
    title: string | null;
    tags: string[];
    excerpt: string;
};

export type JournalEntry = {
    id: number;
    kind: JournalEntryKind;
    local_date: string;
    title: string | null;
    body: string;
    body_html: string;
    tags: string[];
    life_area_id: number | null;
    life_area: { id: number; name: string; color: string } | null;
    created_at: string;
    updated_at: string;
};

export type LearningItemSummary = {
    id: number;
    kind: LearningKind;
    status: LearningStatus;
    title: string;
    url: string | null;
    tags: string[];
    excerpt: string;
};

export type LearningItem = {
    id: number;
    kind: LearningKind;
    status: LearningStatus;
    title: string;
    url: string | null;
    body: string | null;
    body_html: string;
    tags: string[];
    life_area_id: number | null;
    life_area: { id: number; name: string; color: string } | null;
    finished_at: string | null;
    created_at: string;
    updated_at: string;
};
