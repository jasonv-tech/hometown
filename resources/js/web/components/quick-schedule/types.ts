/*  Types                                                              */

export interface RecentCustomer {
    id: number;
    full_name: string;
    email: string | null;
    phone_e164: string | null;
}

export interface CustomerData {
    existingId: number | null;
    name: string;
    email: string;
    phone: string;
}

export interface ServiceData {
    type: string;
    description: string;
    pricingMode: 'manual' | 'ai';
    price: string; // dollars as a string while editing
    aiEstimate?: { min: number; max: number; suggested: number; rationale: string } | null;
}

export interface ScheduleData {
    date: string;
    time: string;
    duration: string;
    notes: string;
}
