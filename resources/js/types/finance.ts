export type BillKind = 'bill' | 'subscription' | 'renewal';

export type Bill = {
    id: number;
    name: string;
    kind: BillKind;
    amount: string;
    currency: string;
    repeat: string | null;
    repeat_interval: number | null;
    next_due_on: string | null;
    remind_days_before: number;
    autopay: boolean;
    payee: string | null;
    notes: string | null;
    cancelled: boolean;
    monthly_cost: string | null;
    /** The due date the latest payment covered, while that date is still to come. */
    paid_for: string | null;
    status: 'paid' | 'overdue' | 'due_soon' | null;
};

export type BillPayment = {
    id: number;
    amount: string;
    currency: string;
    paid_on: string;
    due_on: string | null;
    notes: string | null;
};

export type SavingsGoal = {
    id: number;
    name: string;
    target_amount: string;
    currency: string;
    target_on: string | null;
    notes: string | null;
    archived: boolean;
    saved: string;
    remaining: string;
    percent: number | null;
    months_left: number | null;
    monthly_needed: string | null;
};

export type SavingsContribution = {
    id: number;
    amount: string;
    contributed_on: string;
    notes: string | null;
};
