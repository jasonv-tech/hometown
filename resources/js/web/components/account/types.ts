export interface Skill {
    id: number;
    skill_id?: number;
    name: string;
    category?: string;
    experience_level?: 'starter' | 'solid' | 'pro' | 'expert';
    hourly_rate?: number;
}

export interface Equipment {
    id: number;
    type: 'vehicle' | 'tool';
    name?: string | null;
    tool_name?: string | null;
    vehicle_type?: string | null;
    vehicle_make?: string | null;
    vehicle_model?: string | null;
    vehicle_year?: string | null;
}

export interface Specialty {
    id: number;
    name: string;
    specialty?: string | null;
}

export interface Company {
    id: number;
    name: string;
    service_area?: string;
    service_radius_km?: number | string;
    hourly_rate?: number | string;
    logo_url?: string | null;
    tax_id?: string | null;
    business_phone?: string | null;
    business_email?: string | null;
    website?: string | null;
    business_address?: string | null;
    invoice_footer?: string | null;
    brand_color?: string | null;
    specialty_subtypes?: { id: number; name: string }[];
}
