export type MaintenanceItem = {
    id: number;
    asset_id: number;
    title: string;
    recurrence_rule?: string;
    mode: 'fixed' | 'after_completion';
    due_on: string | null;
    mileage_interval?: number | null;
    due_mileage?: number | null;
    provider: string | null;
    notes?: string | null;
    asset?: {
        id: number;
        name: string;
        type: string;
        current_mileage?: number | null;
    };
};

export type MaintenanceLog = {
    id: number;
    completed_on: string;
    cost: string | null;
    provider: string | null;
    mileage: number | null;
    notes: string | null;
};

export type AssetType =
    | 'home'
    | 'vehicle'
    | 'appliance'
    | 'electronics'
    | 'furniture'
    | 'garden'
    | 'other';

export type Asset = {
    id: number;
    type: AssetType;
    name: string;
    brand: string | null;
    model: string | null;
    serial_number?: string | null;
    location?: string | null;
    purchased_on?: string | null;
    purchase_price?: string | null;
    warranty_expires_on: string | null;
    warranty_provider?: string | null;
    license_plate: string | null;
    vin?: string | null;
    registration_expires_on: string | null;
    insurance_provider?: string | null;
    insurance_expires_on: string | null;
    current_mileage: number | null;
    mileage_recorded_on?: string | null;
    notes?: string | null;
    archived_at: string | null;
    maintenance_items_count?: number;
    documents_count?: number;
};

export type Renewal = {
    asset_id: number;
    asset: string;
    kind: 'warranty' | 'registration' | 'insurance';
    label: string;
    date: string;
    days_left: number;
};

export type AssetDocument = {
    id: number;
    kind: string;
    original_name: string;
    mime_type: string;
    size: number;
    created_at: string;
};
