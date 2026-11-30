import { toast } from 'sonner';
import { BUSINESS_TIME_ZONE } from '@/lib/formatters';

/** "$180" for whole dollars, "$100.50" otherwise, never "$100.5". */
export const currency = (cents: number | undefined | null, opts: { compact?: boolean } = {}): string => {
    const v = (cents ?? 0) / 100;
    const whole = Number.isInteger(v);
    return v.toLocaleString('en-US', {
        style: 'currency',
        currency: 'USD',
        minimumFractionDigits: whole ? 0 : 2,
        maximumFractionDigits: whole ? 0 : 2,
        notation: opts.compact && Math.abs(v) >= 10000 ? 'compact' : 'standard',
    });
};

/** On the way, arrived or started: the pro is on it, on its own day (the server allows no other). */
export const isUnderWay = (status: string | null | undefined): boolean =>
    ['on_route', 'arrived', 'in_progress'].includes(status ?? '');

export const initials = (name: string): string =>
    name
        .split(' ')
        .filter(Boolean)
        .map((w) => w[0]?.toUpperCase())
        .slice(0, 2)
        .join('') || '?';

/**
 * By the hour where the jobs are, as the daily brief reads it: by the browser's
 * clock, the home said "Good afternoon" beside the brief's "Good evening".
 */
export const timeOfDay = (): string => {
    const h = Number(
        new Intl.DateTimeFormat('en-US', { timeZone: BUSINESS_TIME_ZONE, hour: 'numeric', hourCycle: 'h23' }).format(
            new Date(),
        ),
    );
    if (h < 12) return 'Good morning';
    if (h < 18) return 'Good afternoon';
    return 'Good evening';
};

export const isBusinessToday = (iso?: string | null): boolean => !!iso && businessDay(iso) === businessDay(new Date());

/**
 * Copy the pro's public booking page. The server sends the address only once
 * the page is live; before that the pro is taken to where they set it up.
 */
export const copyBookingLink = async (bookingUrl: string | null | undefined): Promise<void> => {
    if (!bookingUrl) {
        // Two things hold it back, and either can be the one missing: its address, and a verified account.
        toast.info(
            'Your booking page isn’t live yet. It needs a public URL, set under Public page, and a verified account.',
        );
        setTimeout(() => {
            window.location.href = '/portal/contractor/public-profile';
        }, 1500);
        return;
    }
    try {
        await navigator.clipboard.writeText(bookingUrl);
        toast.success('Link copied. Customers can book you from it.');
    } catch {
        toast.error(`We couldn’t copy it. Your link is ${bookingUrl}`);
    }
};

/** "": the calendar day an instant falls on where the business is. */
export const businessDay = (iso: string | Date): string =>
    (typeof iso === 'string' ? new Date(iso) : iso).toLocaleDateString('en-CA', { timeZone: BUSINESS_TIME_ZONE });
