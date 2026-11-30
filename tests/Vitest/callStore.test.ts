import { describe, it, expect, beforeEach } from 'vitest';
import { useCallStore } from '@/admin/features/calls/store';

describe('useCallStore', () => {
    beforeEach(() => {
        useCallStore.getState().init('test-key');
    });

    it('init resets to a fresh draft with the given idempotency key', () => {
        const s = useCallStore.getState();
        expect(s.idempotencyKey).toBe('test-key');
        expect(s.draftId).toBeNull();
        expect(s.dirty).toBe(false);
        expect(s.status).toBe('idle');
    });

    it('setPhone marks the draft dirty and stores the E.164 number', () => {
        useCallStore.getState().setPhone('+12285551234');
        const s = useCallStore.getState();
        expect(s.phoneE164).toBe('+12285551234');
        expect(s.dirty).toBe(true);
    });

    it('setZip clears any previous quote + slot + suggested contractor', () => {
        const store = useCallStore.getState();
        store.setQuote({
            contractors_in_zone: 1,
            suggestions: [],
            slots: [],
            price_range: { low: null, high: null },
            fallback: null,
        });
        store.setSlot({ start: '2026-05-01T10:00:00Z', end: '2026-05-01T11:00:00Z', company_id: 7 });
        store.setContractor(7);
        store.setZip('39520');

        const fresh = useCallStore.getState();
        expect(fresh.quote).toBeNull();
        expect(fresh.selectedSlot).toBeNull();
        expect(fresh.selectedContractorId).toBeNull();
    });

    it('snapshot surfaces the fields a backend payload expects', () => {
        const store = useCallStore.getState();
        store.setPhone('+14155551234');
        store.setZip('39520');
        store.setService('Plumbing');

        const snap = store.snapshot();
        expect(snap.phone_e164).toBe('+14155551234');
        expect(snap.zipcode).toBe('39520');
        expect(snap.service_type).toBe('Plumbing');
    });

    it('markClean flips dirty off without touching draft contents', () => {
        const store = useCallStore.getState();
        store.setPhone('+12285551234');
        store.markClean();
        expect(useCallStore.getState().dirty).toBe(false);
        expect(useCallStore.getState().phoneE164).toBe('+12285551234');
    });
});
