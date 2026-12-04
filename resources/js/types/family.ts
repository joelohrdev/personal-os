export type FamilyMember = {
    id: number;
    name: string;
    relationship: string;
    user_id?: number | null;
    birthday: string | null;
    color: string;
    email: string | null;
    phone: string | null;
    notes: string | null;
};

export type UpcomingDate = {
    key: string;
    kind: 'birthday' | 'date';
    title: string;
    date: string;
    member_id: number | null;
    member: string | null;
    years: number | null;
};

export type TimelineEntry = {
    key: string;
    kind: 'event' | 'task' | 'completed' | 'birthday' | 'date' | 'holiday';
    id: number | null;
    occurrence: string | null;
    title: string;
    date: string;
    time: string | null;
    category: string | null;
};

export type FamilyContact = {
    id: number;
    family_member_id: number | null;
    family_member?: { id: number; name: string } | null;
    name: string;
    relationship: string | null;
    phone: string | null;
    email: string | null;
    is_emergency: boolean;
    notes: string | null;
};

export type ImportantDate = {
    id: number;
    title: string;
    month: number;
    day: number;
    year: number | null;
};

export type GiftIdea = {
    id: number;
    idea: string;
    occasion: string | null;
    url: string | null;
    status: 'idea' | 'bought' | 'given';
};
