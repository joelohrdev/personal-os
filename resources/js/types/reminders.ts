export type Reminder = {
    id: number;
    title: string;
    status: 'pending' | 'queued' | 'sent' | 'failed' | 'cancelled';
    scheduled_for: string;
    subject_type: 'task' | 'event' | 'asset' | 'document' | 'bill';
    subject_id: number;
    read: boolean;
};
