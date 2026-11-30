import type { User } from '@/types/user';

/** The shapes the developer controllers render into each page's props. */

export interface PortalBase {
    user: User | null;
    /** The environment the lists open on: test until the account has a live key. */
    startIn?: Environment;
}

export interface RequestRow {
    id: string;
    method: string;
    route: string;
    environment: 'live' | 'test';
    status: number;
    error_code: string | null;
    credits: number;
    latency_ms: number;
    at: string | null;
    kept?: boolean;
}

export interface ActivityItem {
    at: string | null;
    type: string;
    key: string | null;
    key_name: string | null;
    actor: 'you' | 'team' | 'system';
    details: Record<string, unknown>;
}

export type Environment = 'live' | 'test';
