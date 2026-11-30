export interface CrmCustomer {
    id: number;
    company_id: number;
    user_id: number | null;
    first_name: string;
    last_name: string | null;
    full_name: string;
    email: string | null;
    phone_e164: string | null;
    lifecycle_stage: 'lead' | 'active' | 'customer' | 'dormant' | 'churned';
    lifecycle_stage_label: string;
    lifecycle_stage_color: string;
    source: string | null;
    health_score: number | null;
    churn_risk: number | null;
    lifetime_value_cents: number | null;
    /** The finished jobs' prices with this pro, counted by the page (lifetime_value_cents is never written). */
    work_done_cents?: number;
    /** Finished jobs credited to this customer with no price yet: the work done leaves them out. */
    unpriced?: number;
    tags_text: string | null;
    sms_opt_in: boolean;
    email_opt_in: boolean;
    first_hired_at: string | null;
    last_contact_at: string | null;
    last_job_at: string | null;
    created_at: string;
    deals_count?: number;
    appointments_count?: number;
}

export interface CrmLead {
    id: number;
    company_id: number | null;
    customer_id: number | null;
    first_name: string;
    last_name: string | null;
    full_name: string;
    email: string | null;
    phone_e164: string | null;
    service_type: string | null;
    description: string | null;
    budget_hint: string | null;
    zipcode: string | null;
    status: 'new' | 'qualifying' | 'qualified' | 'unqualified' | 'converted' | 'lost';
    status_label: string;
    status_color: string;
    score: number | null;
    source: string | null;
    assigned_user_id: number | null;
    assignee?: { id: number; name: string } | null;
    converted_to_deal_id: number | null;
    received_at: string | null;
    first_response_at: string | null;
    converted_at: string | null;
    created_at: string;
}

export interface CrmDeal {
    id: number;
    company_id: number;
    customer_id: number;
    lead_id: number | null;
    title: string;
    description: string | null;
    stage: 'new' | 'contacted' | 'estimated' | 'proposal_sent' | 'won' | 'lost' | 'stalled';
    stage_label: string;
    stage_color: string;
    stage_changed_at: string | null;
    expected_close_at: string | null;
    value_cents: number | null;
    probability: number | null;
    weighted_value_cents: number | null;
    lost_reason: string | null;
    owner_user_id: number | null;
    customer?: CrmCustomer;
    created_at: string;
    updated_at: string;
}

export interface CrmTask {
    id: number;
    company_id: number;
    title: string;
    description: string | null;
    assignee_user_id: number | null;
    creator_user_id: number | null;
    due_at: string | null;
    completed_at: string | null;
    is_completed: boolean;
    is_overdue: boolean;
    priority: 'low' | 'normal' | 'high' | 'urgent';
    // Null when the task has no priority (TaskResource sends $this->priority?->label()).
    priority_label: string | null;
    priority_color: string;
    channel_hint: 'none' | 'call' | 'sms' | 'email' | 'visit';
    subject_type: string | null;
    subject_id: number | null;
    assignee?: { id: number; name: string } | null;
    created_at: string;
}

export interface ActivityEntry {
    id: number;
    kind: string;
    summary: string;
    actor_type: 'user' | 'system' | 'ai' | 'customer';
    actor_user_id: number | null;
    actor?: { id: number; name: string } | null;
    subject_type: string;
    subject_id: number;
    payload: Record<string, unknown> | null;
    occurred_at: string;
}

export interface CrmQuote {
    id: number;
    company_id: number;
    customer_id: number;
    deal_id: number | null;
    number: string;
    status: 'draft' | 'sent' | 'viewed' | 'approved' | 'declined' | 'expired' | 'converted';
    status_label: string;
    status_color: string;
    currency: string;
    subtotal_cents: number;
    discount_cents: number;
    tax_cents: number;
    total_cents: number;
    deposit_cents: number;
    tax_rate: number | null;
    valid_until: string | null;
    terms: string | null;
    internal_notes: string | null;
    sent_at: string | null;
    first_viewed_at: string | null;
    approved_at: string | null;
    declined_at: string | null;
    converted_at: string | null;
    customer?: CrmCustomer;
    items?: CrmQuoteItem[];
    created_at: string;
}

interface CrmQuoteItem {
    id: number;
    quote_id: number;
    sort_order: number;
    description: string;
    quantity: number;
    unit_price_cents: number;
    line_total_cents: number;
    taxable: boolean;
}

// Kanban types
export type LeadsByStatus = Record<string, CrmLead[]>;

// Pagination
export interface PaginatedResponse<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
}
