import { format, formatDistanceToNow, parseISO } from 'date-fns';
import { formatInTimeZone } from 'date-fns-tz';

const DEFAULT_TZ = 'America/Chicago';

export function formatDate(value: string | Date, pattern = 'PP'): string {
    const date = typeof value === 'string' ? parseISO(value) : value;
    return format(date, pattern);
}

/**
 * A moment where the business is. By default an appointment's time, written as
 * the portal writes it plus the zone: "Wed, Sep 16, 3:00 PM CT", with the year
 * only when it is not this one.
 */
export function formatDateTZ(value: string | Date, pattern?: string): string {
    const date = typeof value === 'string' ? parseISO(value) : value;
    const thisYear = formatInTimeZone(date, DEFAULT_TZ, 'yyyy') === formatInTimeZone(new Date(), DEFAULT_TZ, 'yyyy');
    return formatInTimeZone(
        date,
        DEFAULT_TZ,
        pattern ?? (thisYear ? "EEE, MMM d, h:mm a 'CT'" : "EEE, MMM d, yyyy, h:mm a 'CT'"),
    );
}

export function formatRelative(value: string | Date): string {
    const date = typeof value === 'string' ? parseISO(value) : value;
    return formatDistanceToNow(date, { addSuffix: true });
}

/** "5m ago", "12h ago", "3d ago": for narrow cells where "about 12 hours ago" gets cut. */
export function formatAgo(value: string | Date): string {
    const date = typeof value === 'string' ? parseISO(value) : value;
    const minutes = Math.max(0, Math.round((Date.now() - date.getTime()) / 60000));
    if (minutes < 1) return 'just now';
    if (minutes < 60) return `${String(minutes)}m ago`;
    const hours = Math.round(minutes / 60);
    if (hours < 48) return `${String(hours)}h ago`;
    return `${String(Math.round(hours / 24))}d ago`;
}

export function formatMoney(cents: number | null | undefined, currency = 'USD'): string {
    if (cents === null || cents === undefined) return '—';
    const hasFraction = cents % 100 !== 0;
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency,
        minimumFractionDigits: hasFraction ? 2 : 0,
        maximumFractionDigits: 2,
    }).format(cents / 100);
}

/** Whole dollars, as quotes and listings store them: $180, or $180.50 when there are cents. */
export function formatDollars(dollars: number | null | undefined): string {
    if (dollars === null || dollars === undefined) return '—';
    const hasFraction = dollars % 1 !== 0;
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
        minimumFractionDigits: hasFraction ? 2 : 0,
        maximumFractionDigits: 2,
    }).format(dollars);
}

/** A range in whole dollars ($120-$180), or one price when both ends match. */
export function formatPriceRange(low: number | null, high: number | null): string {
    if (low === null && high === null) return '—';
    if (low !== null && high !== null && low !== high) {
        return `${formatDollars(low)}–${formatDollars(high)}`;
    }
    return formatDollars(low ?? high);
}

/** A stored range ("$720-$1000") written the way the panel writes money: thousands grouped, an en dash between the ends. */
function formatStoredRange(range: string): string {
    return range
        .replace(/\$([\d,]+(?:\.\d+)?)/g, (match: string) => formatDollars(Number(match.slice(1).replace(/,/g, ''))))
        .replace(/(\$[\d,.]+)\s*-\s*(\$)/, '$1–$2');
}

/** A stored price as a number, or null when there is none: MariaDB sends decimals as strings, and "0.00" is no price. */
export function priceValue(value: number | string | null | undefined): number | null {
    const n = value === null || value === undefined || value === '' ? NaN : Number(value);
    return Number.isFinite(n) && n > 0 ? n : null;
}

export interface PricedJob {
    price?: number | string | null;
    price_min?: number | string | null;
    price_max?: number | string | null;
    price_range?: string | null;
}

/** A job's price, one way everywhere in the panel: its stored range, its two ends, or its price; `empty` when it has none. */
export function formatJobPrice(job: PricedJob, empty = 'Not set'): string {
    if (job.price_range && job.price_range.trim() !== '') return formatStoredRange(job.price_range);
    const min = priceValue(job.price_min);
    if (min !== null) return formatPriceRange(min, priceValue(job.price_max) ?? min);
    const price = priceValue(job.price);
    return price !== null ? formatDollars(price) : empty;
}

/** A US number as (601) 555-0143, the portal's own rule. */
export { formatPhone } from '@/lib/formatters';
