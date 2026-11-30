/** An add-on on sale, as StoreShowcase sends it. */
export interface StorePlugin {
    slug: string;
    category: string;
    name: string;
    tagline: string;
    description: string;
    free: boolean;
    /** Sold once; price_cents is what it costs, paid once. */
    once: boolean;
    price_cents: number;
    /** The monthly price of its AI, for a one-time plugin that sells one; 0 when none. */
    ai_cents: number;
    currency: string;
    credits: number;
    /** Set for a feature a plan already holds: which plan. */
    plan: 'every' | 'pro' | 'workforce' | null;
    /** A tool of the plans sold on its own: the plan that also has it. */
    also_in: 'every' | 'pro' | 'workforce' | null;
    /** The day it reached the store, as YYYY-MM-DD. */
    published_at: string | null;
    /** Who built it: Hometown Workforce, or the developer. */
    developer: string;
    /** The stars pros gave it, once enough of them rated it. */
    rating: { average: number; count: number } | null;
}

/** An add-on that is built and waits on a price or a partner. */
export interface ComingPlugin {
    slug: string;
    name: string;
    tagline: string;
}

export interface StoreData {
    plugins: StorePlugin[];
    coming: ComingPlugin[];
    faq: { q: string; a: string }[];
    /** Add-ons nobody has built yet, open for a developer to take. */
    opportunities: Opportunity[];
    /** How many apps and plugins /requests lists. */
    requests_total: number;
    /** The webapp side: who it serves and the plugins each audience asked for. */
    webapp: WebappAudience[];
    /** Anyone can join the developer program, not only the invited. */
    developers_open: boolean;
}

export interface Opportunity {
    name: string;
    text: string;
}

export interface WebappAudience {
    audience: string;
    text: string;
    ideas: string[];
}

/** What /developers shows: whether anyone can join, and the plugins waiting for a builder. */
export interface DevelopersData {
    open: boolean;
    opportunities: Opportunity[];
    requests_total: number;
    webapp: WebappAudience[];
}

export const EMPTY_STORE: StoreData = { plugins: [], coming: [], faq: [], opportunities: [], requests_total: 0, webapp: [], developers_open: false };
export const EMPTY_DEVELOPERS: DevelopersData = { open: false, opportunities: [], requests_total: 0, webapp: [] };

/** "Oct 21, 2026", from the YYYY-MM-DD the server sends. */
export const releaseDate = (day: string | null): string | null =>
    day === null
        ? null
        : new Date(`${day}T12:00:00`).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });

/** The shelf of one-step business setups; it has its own band on the page. */
export const BOX_CATEGORY = 'Business-in-a-Box';

/** Where a pro turns an add-on on: the store inside their account (sign-in first when needed). */
export const portalStore = (slug?: string): string =>
    slug === undefined ? '/portal/contractor/store' : `/portal/contractor/store/${slug}`;

const PLANS = { every: 'Every account', pro: 'In Pro', workforce: 'In Workforce' } as const;

type Priced = Pick<StorePlugin, 'free' | 'once' | 'price_cents' | 'ai_cents' | 'currency' | 'plan' | 'also_in'>;

const money = (cents: number, currency: string): string => (cents / 100).toLocaleString('en-US', { style: 'currency', currency });

/** "Free", "$4.99/mo", "$2.99", or the plan that already holds it. */
export function priceOf(plugin: Priced): string {
    if (plugin.plan !== null) return PLANS[plugin.plan];
    if (plugin.free) return 'Free';
    return plugin.once ? money(plugin.price_cents, plugin.currency) : `${money(plugin.price_cents, plugin.currency)}/mo`;
}

/** The price a card shows big, and the plain words under it: "$4.99" and "a month", or "$2.99" and "once". */
export function priceParts(plugin: Priced): { big: string; small: string } {
    if (plugin.plan === 'every') return { big: 'Free', small: 'in every account' };
    if (plugin.plan !== null) return { big: 'Included', small: plugin.plan === 'pro' ? 'in Pro and Workforce' : 'in Workforce' };
    if (plugin.free) return { big: 'Free', small: 'no subscription' };
    if (plugin.once) {
        const ai = plugin.ai_cents > 0 ? `, AI ${money(plugin.ai_cents, plugin.currency)} a month` : '';
        const plan = plugin.also_in === 'pro' ? ', or in Pro' : plugin.also_in === 'workforce' ? ', or in Workforce' : '';
        return { big: money(plugin.price_cents, plugin.currency), small: `once${ai}${plan}` };
    }
    return { big: money(plugin.price_cents, plugin.currency), small: 'a month' };
}

/** What the card's button says: what happens when a pro taps it. */
export function actionOf(plugin: Pick<StorePlugin, 'free' | 'plan' | 'once'>): string {
    if (plugin.plan === 'every') return 'Open it';
    if (plugin.plan !== null) return 'See plans';
    if (plugin.once) return 'Buy it';
    return plugin.free ? 'Add free' : 'Get it';
}

/** A setup's name without the words every setup shares: "Lawn care". */
export const shortName = (name: string): string => name.replace(/ business setup$/i, '');

/** Where a card leads: the plans for a paid plan's feature, the store in the account for the rest. */
export const hrefOf = (plugin: Pick<StorePlugin, 'slug' | 'plan'>): string =>
    plugin.plan === null || plugin.plan === 'every' ? portalStore(plugin.slug) : '/pricing';
