export interface DealEntry {
    id: number;
    title: string;
    stage: string;
    stage_label: string;
    stage_color: string;
    value_cents: number | null;
    expected_close_date: string | null;
    customer: { id: number; first_name: string; last_name: string; email: string } | null;
    company: { id: number; name: string } | null;
    owner: { id: number; name: string } | null;
    created_at: string | null;
    updated_at: string | null;
}

export interface Stats {
    total_deals: number;
    total_value_cents: number;
    avg_deal_size_cents: number;
    conversion_rate: number;
    won_count: number;
    lost_count: number;
}

export interface CompanyOption {
    id: number;
    name: string;
}
export interface OwnerOption {
    id: number;
    name: string;
}

export interface Filters {
    company_id?: string | undefined;
    owner_id?: string | undefined;
    stage?: string | undefined;
    search?: string | undefined;
    date_from?: string | undefined;
    date_to?: string | undefined;
}

/** Stage config */

export interface StageMeta {
    key: string;
    label: string;
    tone: 'info' | 'primary' | 'warning' | 'success' | 'destructive' | 'neutral';
    bgClass: string;
}

export const STAGES: StageMeta[] = [
    { key: 'new', label: 'New', tone: 'info', bgClass: 'border-t-[hsl(var(--v2-info))]' },
    // A lighter indigo than Proposal sent: the two steps of the same conversation read apart.
    // A hue of its own: indigo at 40 % read as a faded Proposal sent.
    { key: 'contacted', label: 'Contacted', tone: 'primary', bgClass: 'border-t-[hsl(var(--v2-violet))]' },
    { key: 'estimated', label: 'Estimated', tone: 'warning', bgClass: 'border-t-[hsl(var(--v2-warning))]' },
    { key: 'proposal_sent', label: 'Proposal sent', tone: 'primary', bgClass: 'border-t-[hsl(var(--v2-primary))]' },
    { key: 'won', label: 'Won', tone: 'success', bgClass: 'border-t-[hsl(var(--v2-success))]' },
    { key: 'lost', label: 'Lost', tone: 'destructive', bgClass: 'border-t-[hsl(var(--v2-destructive))]' },
    { key: 'stalled', label: 'Stalled', tone: 'neutral', bgClass: 'border-t-[hsl(var(--v2-fg-subtle))]' },
];

export const STAGE_TONE: Record<string, 'primary' | 'info' | 'warning' | 'success' | 'destructive' | 'neutral'> = {
    new: 'info',
    contacted: 'primary',
    estimated: 'warning',
    proposal_sent: 'primary',
    won: 'success',
    lost: 'destructive',
    stalled: 'neutral',
};
