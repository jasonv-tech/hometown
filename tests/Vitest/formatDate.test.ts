import { describe, it, expect, beforeEach, afterEach, vi } from 'vitest';
import { formatDate, WITH_YEAR } from '@/lib/formatters';

// Mississippi: a bare date read as midnight UTC lands on the evening before.
// And a list does not repeat this year on every row.

describe('formatDate', () => {
    beforeEach(() => {
        vi.useFakeTimers({ toFake: ['Date'] });
        vi.setSystemTime(new Date('2026-09-26T15:00:00Z'));
    });
    afterEach(() => vi.useRealTimers());

    it('keeps a bare calendar day on its own day', () => {
        expect(formatDate('2026-09-30')).toBe('Sep 30');
        expect(formatDate('2026-12-01', { month: 'long', day: 'numeric', year: 'numeric' })).toBe('December 1, 2026');
    });

    it('reads a timestamp on the day it fell where the business is', () => {
        expect(formatDate('2026-09-30T15:00:00Z')).toBe('Sep 30');
        expect(formatDate('2026-10-01T03:00:00Z')).toBe('Sep 30');
    });

    it('names the year only when it is not this one, and on a document always', () => {
        expect(formatDate('2025-12-31')).toBe('Dec 31, 2025');
        // 1 a.m. UTC on New Year's Day is still the evening before in Mississippi.
        expect(formatDate('2027-01-01T01:00:00Z')).toBe('Dec 31');
        expect(formatDate('2026-09-30', WITH_YEAR)).toBe('Sep 30, 2026');
    });
});
