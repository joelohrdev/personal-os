export type MaintenanceItem = {
    id: number;
    asset_id: number;
    title: string;
    recurrence_rule?: string;
    mode: 'fixed' | 'after_completion';
    due_on: string | null;
    provider: string | null;
    notes?: string | null;
    asset?: { id: number; name: string; type: string };
};

export type MaintenanceLog = {
    id: number;
    completed_on: string;
    cost: string | null;
    provider: string | null;
    mileage: number | null;
    notes: string | null;
};
