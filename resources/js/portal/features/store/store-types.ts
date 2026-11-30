export interface PluginCard {
    slug: string;
    category: string | null;
    name: string;
    tagline: string;
    description_md: string;
    pricing_model: 'free' | 'monthly' | 'one_time' | 'included';
    monthly_price_cents: number;
    /** A one-time plugin: what it costs, paid once. */
    one_time_price_cents: number;
    /** A one-time plugin's AI, sold by the month on top of it. */
    ai_monthly_price_cents: number;
    sells_ai: boolean;
    /** The pro pays for its AI. */
    ai_entitled: boolean;
    /** It has a price to pay on the web; without one it is coming. */
    on_sale: boolean;
    ai_on_sale: boolean;
    currency: string;
    included_credits: number;
    entitled: boolean;
    /** The pro's plan already gives everything it does. */
    included: boolean;
    /** For a feature a plan already holds: which plan. */
    plan: 'every' | 'pro' | 'workforce' | null;
    installed: boolean;
    settings: Record<string, unknown> | null;
    min_app_version: string | null;
    /** The day it reached the store, as YYYY-MM-DD. */
    published_at: string | null;
    /** Who built it: Hometown Workforce, or the developer. */
    developer: string;
    /** The stars pros gave it, once enough of them rated it. */
    rating: { average: number; count: number } | null;
    /** The stars this pro gave it, if they rated it. */
    my_rating: number | null;
}

/** The pro uses it: turned on, or already theirs through their plan. */
export const inUse = (card: PluginCard): boolean =>
    card.installed || card.included || (card.pricing_model === 'included' && card.entitled);

/** "Oct 21, 2026", from the YYYY-MM-DD the server sends. */
export const releaseDate = (day: string | null): string | null =>
    day === null ? null : new Date(`${day}T12:00:00`).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });

const PLANS = { every: 'Every account', pro: 'Part of Pro', workforce: 'Part of Workforce' } as const;

export const money = (cents: number, currency: string): string =>
    (cents / 100).toLocaleString('en-US', { style: 'currency', currency });

export const priceOf = (card: PluginCard): string => {
    if (card.plan !== null) return PLANS[card.plan];
    if (card.pricing_model === 'free') return 'Free';
    if (card.pricing_model === 'one_time') {
        const once = `${money(card.one_time_price_cents, card.currency)} once`;
        return card.sells_ai ? `${once}, AI ${money(card.ai_monthly_price_cents, card.currency)} a month` : once;
    }
    return `${money(card.monthly_price_cents, card.currency)} a month`;
};

/** "Free", "$4.99/mo" or "$2.99", for a pill. */
export const priceShort = (card: PluginCard): string => {
    if (card.plan !== null) return { every: 'Every account', pro: 'In Pro', workforce: 'In Workforce' }[card.plan];
    if (card.pricing_model === 'free') return 'Free';
    if (card.pricing_model === 'one_time') return card.entitled ? 'Yours' : money(card.one_time_price_cents, card.currency);
    return `${money(card.monthly_price_cents, card.currency)}/mo`;
};
