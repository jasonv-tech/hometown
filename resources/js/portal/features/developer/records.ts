import type { Json } from '@/components/security/usePasswordConfirm';

/** What the account keeps with the Records add-on, as the retention page receives it. */
export interface RecordsSummary {
    live: number;
    test: number;
    cap: number;
    reported: { day?: string; count?: number; month_max?: number } | null;
}

export const isJson = (value: unknown): value is Json =>
    typeof value === 'object' && value !== null && !Array.isArray(value);
