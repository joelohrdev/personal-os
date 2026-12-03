export type InboxItem = {
    id: number;
    raw_text: string;
    processed_at: string | null;
    target_type: 'task' | null;
    target_id: number | null;
};
