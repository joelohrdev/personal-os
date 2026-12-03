export type DocumentCategory =
    | 'identity'
    | 'insurance'
    | 'medical'
    | 'school'
    | 'financial'
    | 'legal'
    | 'vehicle'
    | 'home'
    | 'receipt'
    | 'warranty'
    | 'manual'
    | 'other';

export type StoredDocument = {
    id: number;
    asset_id: number | null;
    family_member_id: number | null;
    title: string;
    category: DocumentCategory;
    is_private: boolean;
    expires_on: string | null;
    notes?: string | null;
    original_name: string;
    mime_type: string;
    size: number;
    created_at: string;
    asset?: { id: number; name: string } | null;
    family_member?: { id: number; name: string } | null;
};
