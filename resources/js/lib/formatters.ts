/**
 * A bare "" is a calendar day. `new Date()` reads it as midnight UTC, which in the Americas is still the day before:
 * "Valid until Sep 29".
 */
function parseDate(dateString: string): Date {
    const day = /^(\d{4})-(\d{2})-(\d{2})$/.exec(dateString);
    return day ? new Date(Number(day[1]), Number(day[2]) - 1, Number(day[3])) : new Date(dateString);
}

/** The year a moment falls in where the business is; a calendar day keeps its own. */
function yearOf(date: Date, calendarDay = false): number {
    return calendarDay
        ? date.getFullYear()
        : Number(date.toLocaleDateString('en-US', { year: 'numeric', timeZone: BUSINESS_TIME_ZONE }));
}

/** A date from this year needs no year: "Sep 10". One from another year says it: "". */
function yearIfNotThisOne(date: Date, calendarDay = false): Intl.DateTimeFormatOptions {
    return yearOf(date, calendarDay) === yearOf(new Date()) ? {} : { year: 'numeric' };
}

/** A date with its year, for a document: an invoice or a quote is read long after this year ends. */
export const WITH_YEAR: Intl.DateTimeFormatOptions = { month: 'short', day: 'numeric', year: 'numeric' };

/**
 * A calendar day as it was written, and a moment on the day it fell where the
 * business is: a job at 10 PM on September 30 in Mississippi is not October 1
 * on a laptop set to UTC.
 */
export function formatDate(dateString: string | null | undefined, options?: Intl.DateTimeFormatOptions): string {
    if (!dateString) return '';
    const date = parseDate(dateString);
    if (isNaN(date.getTime())) return '';
    const calendarDay = /^\d{4}-\d{2}-\d{2}$/.test(dateString);
    return date.toLocaleDateString('en-US', {
        ...(options ?? { month: 'short', day: 'numeric', ...yearIfNotThisOne(date, calendarDay) }),
        ...(calendarDay ? {} : { timeZone: BUSINESS_TIME_ZONE }),
    });
}

/** A US number as (601) 555-0143; anything else as it came. */
export function formatPhone(value: string | null | undefined): string {
    if (!value) return '';
    const digits = value.replace(/\D/g, '');
    const ten = digits.length === 11 && digits.startsWith('1') ? digits.slice(1) : digits;
    return ten.length === 10 ? `(${ten.slice(0, 3)}) ${ten.slice(3, 6)}-${ten.slice(6)}` : value;
}

/** A customer as the pro knows them: the name, or else the phone, or else the email. */
export function customerName(
    customer:
        | {
              full_name?: string | null;
              first_name?: string | null;
              last_name?: string | null;
              phone?: string | null;
              phone_e164?: string | null;
              email?: string | null;
          }
        | null
        | undefined,
): string | null {
    if (!customer) return null;
    const name = customer.full_name || [customer.first_name, customer.last_name].filter(Boolean).join(' ');
    return (name || formatPhone(customer.phone_e164 ?? customer.phone) || customer.email) ?? null;
}

/** Jobs happen where the business is (app/Support/Timezone.php), whatever the browser's zone. */
export const BUSINESS_TIME_ZONE = 'America/Chicago';

/**
 * When an appointment happens, in the zone it happens in, one way on every
 * page: "Wed, Sep 16, 3:00 PM", with the year only when it is not this one.
 */
export function formatAppointmentTime(
    dateString: string | null | undefined,
    options?: Intl.DateTimeFormatOptions,
): string {
    if (!dateString) return '';
    const date = new Date(dateString);
    if (isNaN(date.getTime())) return '';
    return date.toLocaleString('en-US', {
        ...(options ?? {
            weekday: 'short',
            month: 'short',
            day: 'numeric',
            ...yearIfNotThisOne(date),
            hour: 'numeric',
            minute: '2-digit',
        }),
        timeZone: BUSINESS_TIME_ZONE,
    });
}

/** A moment with its time, where the business is: a task due at 9 AM reads 9 AM from any laptop. */
export function formatDateTime(dateString: string | null | undefined): string {
    if (!dateString) return '';
    const date = new Date(dateString);
    if (isNaN(date.getTime())) return '';
    return date.toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
        ...yearIfNotThisOne(date),
        hour: 'numeric',
        minute: '2-digit',
        hour12: true,
        timeZone: BUSINESS_TIME_ZONE,
    });
}

/**
 * Format a 24-hour "HH:mm" string (e.g. "09:00", "17:30") as US 12-hour
 * with AM/PM (e.g. "9:00 AM", "5:30 PM"). Returns the raw input on
 * malformed values.
 */
export function format12Hour(hhmm: string | null | undefined): string {
    if (!hhmm) return '';
    const m = /^(\d{1,2}):(\d{2})/.exec(hhmm);
    if (!m) return hhmm;
    let h = parseInt(m[1] ?? '0', 10);
    const min = m[2] ?? '00';
    const ampm = h >= 12 ? 'PM' : 'AM';
    h = h % 12 || 12;
    return `${String(h)}:${min} ${ampm}`;
}

/**
 * Money with its currency's symbol and the reader's way of writing numbers: "$1,250.00" in en-US,
 * "1250,00 €" in es-ES, "MX$1,250.00" read in en-US. Nothing passed means dollars in en-US.
 */
export function formatCurrency(amount: number | null | undefined, currency = 'USD', locale = 'en-US'): string {
    return new Intl.NumberFormat(locale, { style: 'currency', currency }).format(amount ?? 0);
}

/**
 * Money as people read it: "$714", or "$249.50" when there are cents. KPIs and
 * lists use it; an invoice or a quote itself keeps formatCurrency's two decimals.
 */
export function formatDollars(amount: number | null | undefined, currency = 'USD'): string {
    const n = amount ?? 0;
    return n.toLocaleString('en-US', {
        style: 'currency',
        currency,
        minimumFractionDigits: Number.isInteger(n) ? 0 : 2,
        maximumFractionDigits: 2,
    });
}

export function formatRelativeTime(dateString: string): string {
    const date = new Date(dateString);
    const now = new Date();
    const diffMs = now.getTime() - date.getTime();
    const diffSeconds = Math.floor(diffMs / 1000);
    const diffMinutes = Math.floor(diffSeconds / 60);
    const diffHours = Math.floor(diffMinutes / 60);
    const diffDays = Math.floor(diffHours / 24);

    if (diffSeconds < 60) return 'just now';
    if (diffMinutes < 60) return `${String(diffMinutes)}m ago`;
    if (diffHours < 24) return `${String(diffHours)}h ago`;
    if (diffDays < 7) return `${String(diffDays)}d ago`;
    return formatDate(dateString);
}

/** A job's price as the customer was quoted it: "$714-$1,071" for a range, "$714" for one figure, null for none. */
export function formatJobPrice(
    price: number | null | undefined,
    min?: number | null,
    max?: number | null,
): string | null {
    const dollars = (n: number) => '$' + formatNumber(Math.round(n));
    if (min != null && max != null && min > 0 && max > min) return `${dollars(min)}–${dollars(max)}`;
    if (price != null && price > 0) return dollars(price);
    return null;
}

/**
 * A job's figure in a list with no label beside it: a finished job reads what was charged,
 * or "No price yet" (its estimate is not what was charged); any other reads its price or range.
 */
export function formatJobAmount(job: {
    status: string;
    price?: number | null;
    price_min?: number | null;
    price_max?: number | null;
}): string | null {
    if (job.status === 'completed')
        return job.price != null && job.price > 0 ? '$' + formatNumber(Math.round(job.price)) : 'No price yet';
    return formatJobPrice(job.price, job.price_min, job.price_max);
}

function formatNumber(n: number): string {
    return new Intl.NumberFormat('en-US').format(n);
}

/** "$1147-$1420" as a person reads it: "$1,147-$1,420". The stored range keeps no comma and a plain hyphen. */
export function withThousands(range: string): string {
    return range
        .replace(/\$(\d{4,})(?!\d|,\d)/g, (match: string) => '$' + formatNumber(Number(match.slice(1))))
        .replace(/(\$[\d,.]+)\s*-\s*(\$)/, '$1–$2');
}
