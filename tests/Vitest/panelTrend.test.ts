import { describe, expect, it } from 'vitest';
import { pctChange } from '@/admin/lib/trend';

// The panel said "+100% vs the same days last month" for a first month of work: from $0 it is no percent.
describe('the change against last month', () => {
    it('says nothing when the month before had nothing', () => {
        expect(pctChange(113000, 0)).toBeNull();
        expect(pctChange(0, 0)).toBeNull();
    });

    it('rounds the change in percent', () => {
        expect(pctChange(20300, 4987)).toBe(307);
        expect(pctChange(500, 1000)).toBe(-50);
    });
});
