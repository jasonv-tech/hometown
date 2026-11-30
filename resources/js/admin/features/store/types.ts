export interface AdminPlugin {
    id: number;
    slug: string;
    name: string;
    category: string | null;
    kind: string;
    status: 'draft' | 'review' | 'published' | 'retired';
    pricing_model: 'free' | 'monthly' | 'one_time' | 'included';
    monthly_price_cents: number;
    one_time_price_cents: number;
    ai_monthly_price_cents: number;
    included_credits: number;
    stripe_price_id: string | null;
    stripe_one_time_price_id: string | null;
    stripe_ai_price_id: string | null;
    apple_sku: string | null;
    google_sku: string | null;
    installs: number;
    locales: string[];
}
