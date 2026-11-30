/** Numbers and times as the reader writes them. */

export function formatCount(value: number, locale: string): string {
    return new Intl.NumberFormat(locale).format(value);
}

export function formatWhen(iso: string | null, locale: string): string {
    if (iso === null) return '';
    return new Intl.DateTimeFormat(locale, {
        month: 'short',
        day: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
    }).format(new Date(iso));
}

export function formatDay(iso: string | null, locale: string): string {
    if (iso === null) return '';
    return new Intl.DateTimeFormat(locale, { month: 'short', day: 'numeric', year: 'numeric' }).format(new Date(iso));
}
