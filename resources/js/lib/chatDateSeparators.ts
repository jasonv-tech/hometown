/**
 * Group chat messages by day and emit WhatsApp-style separator labels. Rules: - Today → "Today" - Yesterday →
 * "Yesterday" - Within the past 6 days → weekday name ("Monday", "Tuesday"…) - Earlier this year → "18 de abril" /
 * "April 18" - Older → "18 de abril de 2024" / "" Locale follows the browser's preferred language.
 */
export interface MessageLike {
    id: number | string;
    created_at: string;
}

export interface DayGroup<T extends MessageLike> {
    key: string;
    label: string;
    items: T[];
}

const startOfDay = (d: Date) => new Date(d.getFullYear(), d.getMonth(), d.getDate()).getTime();

function formatSeparatorLabel(iso: string, now = new Date()): string {
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return '';
    const today = startOfDay(now);
    const that = startOfDay(d);
    const dayMs = 86_400_000;
    const diffDays = Math.round((today - that) / dayMs);

    if (diffDays === 0) return labelFor('today');
    if (diffDays === 1) return labelFor('yesterday');

    if (diffDays > 1 && diffDays < 7) {
        return d.toLocaleDateString('en-US', { weekday: 'long' });
    }

    const sameYear = d.getFullYear() === now.getFullYear();
    // The interface is in English: a separator in the browser's language read "10 DE SEPTIEMBRE".
    return d.toLocaleDateString(
        'en-US',
        sameYear ? { day: 'numeric', month: 'long' } : { day: 'numeric', month: 'long', year: 'numeric' },
    );
}

function labelFor(kind: 'today' | 'yesterday'): string {
    const lang = navigator.language.toLowerCase();
    if (lang.startsWith('es')) return kind === 'today' ? 'Hoy' : 'Ayer';
    return kind === 'today' ? 'Today' : 'Yesterday';
}

export function groupMessagesByDay<T extends MessageLike>(messages: T[]): DayGroup<T>[] {
    const groups: DayGroup<T>[] = [];
    let currentKey: string | null = null;
    let current: DayGroup<T> | null = null;

    for (const m of messages) {
        const d = new Date(m.created_at);
        if (Number.isNaN(d.getTime())) continue;
        const key = `${String(d.getFullYear())}-${String(d.getMonth())}-${String(d.getDate())}`;
        if (key !== currentKey || !current) {
            current = { key, label: formatSeparatorLabel(m.created_at), items: [] };
            groups.push(current);
            currentKey = key;
        }
        current.items.push(m);
    }

    return groups;
}
