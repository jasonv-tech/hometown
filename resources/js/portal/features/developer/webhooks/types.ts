import type { CopyKey, Translate } from '@/portal/copy/use-copy';
import type { User } from '@/types/user';

/** What the webhooks page reads from the server: endpoints of both environments and the last 30 days of events. */

export type Environment = 'live' | 'test';

export interface Endpoint {
    id: string;
    url: string;
    description: string | null;
    events: string[];
    status: 'active' | 'disabled';
    disabled_reason: 'failed_deliveries' | 'disabled_by_owner' | null;
    environment: Environment;
    secret_prefix: string;
    consecutive_failures: number;
    created_at: string | null;
}

export interface EventRow {
    id: string;
    type: string;
    environment: Environment;
    created_at: string | null;
    attempts: number;
    endpoints: number;
    delivered: number;
    retrying: boolean;
    recent: boolean;
    last_status: number | null;
}

export interface Delivery {
    endpoint: string | null;
    attempt: number;
    status_code: number | null;
    error: string | null;
    duration_ms: number | null;
    delivered_at: string | null;
    next_attempt_at: string | null;
    created_at: string | null;
}

export interface WebhooksPageProps {
    user: User | null;
    tenant: { id: string; name: string; status: string } | null;
    endpoints: Endpoint[];
    events: EventRow[];
    eventTypes: string[];
    egressIp: string;
    maxEndpoints: number;
    supportEmail: string;
    /** The environment the page opens on when no endpoint says otherwise. */
    startIn?: Environment;
}

/** A date and time in the account's locale, such as Oct 18, 3:05 PM. */
export const when = (iso: string | null, locale: string): string =>
    iso
        ? new Date(iso).toLocaleString(locale, { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' })
        : '';

/** A count in words, from the key for one and the key for many; both texts hold {count}. */
export const counted = (t: Translate, count: number, one: CopyKey, many: CopyKey): string =>
    t(count === 1 ? one : many, { count });
