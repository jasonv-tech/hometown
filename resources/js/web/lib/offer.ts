/**
 * The launch giveaway, in one place: the price and the "free for six months" line, so no two pages quote different
 * prices. More in docs/internal/audit/offer.ts.md.
 */
function fromServer(): { free_until?: string; price_after?: string; pro_price?: string } {
    if (typeof document === 'undefined') return {};
    try {
        const raw = document.querySelector('meta[name="hw-offer"]')?.getAttribute('content');
        return raw ? (JSON.parse(raw) as { free_until?: string; price_after?: string; pro_price?: string }) : {};
    } catch {
        return {};
    }
}

const server = fromServer();

/** Same day as `offer.free_until` in config/offer.php. */
export const FREE_UNTIL_LABEL = server.free_until || 'December 1';

/** What Workforce costs: `offer.price_after`. "TBD" until the owner sets it. */
export const PRICE_AFTER = server.price_after || 'TBD';

/** What Pro costs: `offer.pro_price`. */
export const PRO_PRICE = server.pro_price || '$9.99 a month';

/** False while the price reads "TBD". */
export const PRICE_KNOWN = PRICE_AFTER.toUpperCase() !== 'TBD';

/** Both plans in a sentence that reads right whether the price is set or not. */
export const PRICE_LINE = PRICE_KNOWN
    ? `Pro is ${PRO_PRICE}, and Workforce is ${PRICE_AFTER}.`
    : 'You will see every plan and its price in the app before you pay anything.';
