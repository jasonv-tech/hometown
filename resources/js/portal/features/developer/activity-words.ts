import { hasCopy, type Translate } from '@/portal/copy/use-copy';
import type { ActivityItem } from './types';

/** A detail as the line shows it: an environment by its name in the page's language, anything else as it came. */
function detail(name: string, value: unknown, t: Translate): string | number {
    if (name === 'environment' && (value === 'test' || value === 'live')) return t(`env.${value}`);
    return typeof value === 'string' || typeof value === 'number' ? value : JSON.stringify(value);
}

/** The text of an activity type; one the catalog does not name yet reads as a plain account change. */
export function describeActivity(item: ActivityItem, t: Translate): string {
    const key = `activity.${item.type}`;
    if (!hasCopy(key)) return t('activity.other');
    const details = Object.fromEntries(Object.entries(item.details).map(([k, v]) => [k, detail(k, v, t)]));
    return t(key, { key: item.key_name ?? item.key ?? '', ...details });
}
