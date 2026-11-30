import { describe, it, expect, beforeEach, afterEach, vi } from 'vitest';
import {
    formatMoney,
    formatPriceRange,
    formatDate,
    formatDateTZ,
    formatJobPrice as panelJobPrice,
} from '@/admin/lib/formatters';
import {
    formatAppointmentTime,
    formatDateTime,
    formatDollars,
    formatJobAmount,
    formatJobPrice,
    withThousands,
} from '@/lib/formatters';

describe('formatters', () => {
    describe('formatMoney', () => {
        it('renders em-dash for null/undefined', () => {
            expect(formatMoney(null)).toBe('—');
            expect(formatMoney(undefined)).toBe('—');
        });

        it('converts cents to USD with no fractional digits for round numbers', () => {
            expect(formatMoney(12000)).toBe('$120');
        });

        it('preserves fractional cents when non-zero', () => {
            expect(formatMoney(12050)).toBe('$120.50');
        });
    });

    // Dollars, not cents: the quote's price range comes from
    // ProviderSearchService in dollars (0d2609b).
    describe('formatPriceRange', () => {
        it('returns em-dash when both ends are null', () => {
            expect(formatPriceRange(null, null)).toBe('—');
        });

        it('returns a single value when low and high match', () => {
            expect(formatPriceRange(120, 120)).toBe('$120');
        });

        it('returns a range when the ends differ', () => {
            expect(formatPriceRange(120, 180)).toBe('$120–$180');
        });

        it('collapses to the defined end when only one is present', () => {
            expect(formatPriceRange(null, 120)).toBe('$120');
            expect(formatPriceRange(120.5, null)).toBe('$120.50');
        });
    });

    describe('formatDate', () => {
        it('formats an ISO string into the short locale form', () => {
            expect(formatDate('2026-04-20T00:00:00.000Z')).toMatch(/Apr 1?9, 2026|Apr 20, 2026/);
        });
    });
});

describe('withThousands', () => {
    it('puts the thousands comma and the range dash in a range the engine stored without them', () => {
        expect(withThousands('$1147-$1420')).toBe('$1,147–$1,420');
        expect(withThousands('$150-$200')).toBe('$150–$200');
        expect(withThousands('$1,147-$1,420')).toBe('$1,147–$1,420');
    });
});

describe('a job price as the customer was quoted it', () => {
    it('is the range when there is one, in whole dollars', () => {
        expect(formatJobPrice(714, 714, 1071)).toBe('$714–$1,071');
    });

    it('is the one figure when the ends match, and nothing when there is none', () => {
        expect(formatJobPrice(180, 180, 180)).toBe('$180');
        expect(formatJobPrice(0, null, null)).toBeNull();
    });

    it('in the panel, a stored range gets the same dash', () => {
        expect(panelJobPrice({ price_range: '$714-$1,071' })).toBe('$714–$1,071');
    });
});

// KPIs and lists read "$0" on one page and "$0.00" on the next.
describe('money in the portal', () => {
    it('shows cents only when there are cents', () => {
        expect(formatDollars(0)).toBe('$0');
        expect(formatDollars(714)).toBe('$714');
        expect(formatDollars(249.5)).toBe('$249.50');
        expect(formatDollars(1234.56)).toBe('$1,234.56');
        expect(formatDollars(null)).toBe('$0');
    });
});

// "$720-$1000" beside "$1,133", and "$0" for a job with no price (MariaDB sends "0.00", which is truthy).
describe('money in the panel', () => {
    it('groups thousands in a stored range', () => {
        expect(panelJobPrice({ price_range: '$720-$1000' })).toBe('$720–$1,000');
        expect(panelJobPrice({ price_range: '$1200 - $1850.5' })).toBe('$1,200–$1,850.50');
    });

    it('says a job has no price rather than $0', () => {
        expect(panelJobPrice({ price: '0.00', price_min: null, price_max: null, price_range: null })).toBe('Not set');
        expect(panelJobPrice({ price: '0.00' }, '—')).toBe('—');
        expect(panelJobPrice({ price: '180.00' })).toBe('$180');
        expect(panelJobPrice({ price: 0, price_min: '756.00', price_max: '1133.00' })).toBe('$756–$1,133');
    });
});

// A task due at 9:00 AM in Mississippi read 3:00 PM on a laptop set to UTC.
describe('a moment in the portal', () => {
    beforeEach(() => {
        vi.useFakeTimers({ toFake: ['Date'] });
        vi.setSystemTime(new Date('2026-09-26T15:00:00Z'));
    });
    afterEach(() => vi.useRealTimers());

    it('reads in the business time zone, whatever the browser says', () => {
        expect(formatDateTime('2026-10-06T14:00:00Z')).toBe('Oct 6, 9:00 AM');
        expect(formatDateTime('2027-01-06T15:00:00Z')).toBe('Jan 6, 2027, 9:00 AM');
    });

    // One appointment read four ways across the pages: "Wed, Sep 16, 3:00 PM",
    // "Wed, Sep 16 at 3:00 PM", "Wed, Sep 16 · 3:00 PM CT" and "Sep 16 · 3:00 PM".
    it('writes an appointment one way, and the panel adds its zone', () => {
        expect(formatAppointmentTime('2026-09-16T20:00:00Z')).toBe('Wed, Sep 16, 3:00 PM');
        expect(formatDateTZ('2026-09-16T20:00:00Z')).toBe('Wed, Sep 16, 3:00 PM CT');
        expect(formatAppointmentTime('2027-01-06T15:00:00Z')).toBe('Wed, Jan 6, 2027, 9:00 AM');
        expect(formatDateTZ('2027-01-06T15:00:00Z')).toBe('Wed, Jan 6, 2027, 9:00 AM CT');
    });

    // The Jobs list gave a finished job with no price its estimate, "$317-$475", beside "No price yet" for the same job
    // on Home and in Reports.
    describe('formatJobAmount', () => {
        it('says a finished job has no price yet instead of its estimate', () => {
            expect(formatJobAmount({ status: 'completed', price: null, price_min: 317, price_max: 475 })).toBe(
                'No price yet',
            );
        });

        it('gives a finished job what was charged', () => {
            expect(formatJobAmount({ status: 'completed', price: 400, price_min: 317, price_max: 475 })).toBe('$400');
        });

        it('gives a job ahead its estimate', () => {
            expect(formatJobAmount({ status: 'scheduled', price: 317, price_min: 317, price_max: 475 })).toBe(
                '$317–$475',
            );
        });
    });
});
