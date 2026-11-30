/** What the billing page knows about buying, as BillingController sends it. */

export type ProfileField = 'legal_name' | 'tax_id' | 'line1' | 'line2' | 'city' | 'region' | 'postal_code' | 'country';

export interface Purchase {
    ready: boolean;
    profile: Record<ProfileField, string>;
    missing: ('legal_name' | 'address' | 'country')[];
    card_on_file: boolean;
    monthly_cap: number | null;
    auto_topup: { threshold: number | null; pack: string | null };
    /** The account's billing currency: the catalog's amounts are in its minor unit. */
    currency: string;
    packs: { name: string; credits: number; amount_cents: number }[];
    plans: { name: 'plan_api_business' | 'addon_records'; amount_cents: number; included: number }[];
    subscriptions: { plan: string; status: string; renews_at: string | null }[];
}
