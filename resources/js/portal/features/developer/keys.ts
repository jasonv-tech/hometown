import type { Translate } from '@/portal/copy/use-copy';

/** A key as the keys page shows it. */
export interface Key {
    id: string;
    name: string;
    environment: 'live' | 'test';
    prefix: string;
    cidrs: string[];
    last_used_at: string | null;
    expires_at: string | null;
    revoked_at: string | null;
    paused_at: string | null;
    created_at: string | null;
}

export type KeyChange = 'rotate' | 'revoke' | 'pause' | 'resume';

export type KeyTone = 'success' | 'warning' | 'danger' | 'neutral';

/** A key's state in words and in the tone of its badge: active reads as fine, paused and expiring as needing a look. */
export function keyState(k: Key, t: Translate): { label: string; tone: KeyTone } {
    if (k.revoked_at !== null) return { label: t('keys.state.revoked'), tone: 'neutral' };
    if (k.paused_at !== null) return { label: t('keys.state.paused'), tone: 'danger' };
    if (k.expires_at !== null) return { label: t('keys.state.expiring'), tone: 'warning' };
    return { label: t('keys.state.active'), tone: 'success' };
}

/** Addresses typed one per line or separated by commas or spaces. */
export function addresses(text: string): string[] {
    return text.split(/[\s,]+/).filter((a) => a !== '');
}
