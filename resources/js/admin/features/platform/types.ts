/** The Estimate API panel's data, as PlatformOverview builds it. Money is in the minor unit of its currency. */

export type Stage = 'opened' | 'testing' | 'live' | 'paying';

export type Money = Record<string, number>;

export interface Tenant {
    id: number;
    public_id: string;
    name: string;
    status: 'pending' | 'active' | 'suspended';
    region: string;
    currency: string;
    owner: string | null;
    opened_at: string | null;
    last_call_at: string | null;
    stage: Stage;
    balance: number;
    live_calls: number;
    test_calls: number;
    errors: number;
    credits_spent: number;
    cost_live_micro: number;
    cost_test_micro: number;
    revenue: Money;
    credits_sold: number;
    credits_given: number;
    p95_ms: number | null;
}

export interface Day {
    day: string;
    calls: number;
    test_calls: number;
    errors: number;
}

export interface Grant {
    at: string | null;
    tenant: string | null;
    credits: number;
    note: string | null;
    by: string | null;
}

export interface Totals {
    active_tenants: number;
    live_calls: number;
    test_calls: number;
    cost_live_micro: number;
    cost_test_micro: number;
    revenue: Money;
    credits_sold: number;
    credits_given: number;
    p95_ms: number | null;
    stages: Partial<Record<Stage, number>>;
}

export interface Overview {
    days: number;
    windows: number[];
    tenants: Tenant[];
    series: Day[];
    totals: Totals;
    grants: Grant[];
    /** What one credit is worth at list price, in US cents. */
    creditCents: number;
}

export const count = (n: number): string => n.toLocaleString('en-US');

/** Model cost is kept in micro-dollars; the panel shows dollars and cents. */
export const dollars = (micro: number): string =>
    (micro / 1_000_000).toLocaleString('en-US', { style: 'currency', currency: 'USD' });

/** Revenue in each currency it came in, "USD 90 · MXN 1,620", or a dash when there is none. */
export const revenueText = (money: Money): string => {
    const parts = Object.entries(money)
        .filter(([, cents]) => cents > 0)
        .map(([currency, cents]) =>
            (cents / 100).toLocaleString('en-US', { style: 'currency', currency, currencyDisplay: 'code' }),
        );
    return parts.length === 0 ? '—' : parts.join(' · ');
};

export const seconds = (ms: number | null): string => (ms === null ? '—' : `${(ms / 1000).toFixed(1)}\u00a0s`);

export const shortDate = (iso: string | null): string =>
    iso === null ? '—' : new Date(iso).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });

export const STAGES: Record<Stage, { label: string; tone: 'neutral' | 'primary' | 'success' | 'warning' }> = {
    opened: { label: 'Opened', tone: 'neutral' },
    testing: { label: 'Testing', tone: 'warning' },
    live: { label: 'Live key', tone: 'primary' },
    paying: { label: 'Paying', tone: 'success' },
};
