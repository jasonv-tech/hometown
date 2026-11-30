import { describe, it, expect } from 'vitest';
import { serviceArea } from '@/admin/lib/service-area';

// A pro's page said "Service area: ZIP 39531" and the list "Biloxi, MS 39531 · Within 25 miles".
describe('a pro’s service area', () => {
    it('is what they typed, their ZIP once, and how far out they go', () => {
        expect(serviceArea({ service_area: 'Biloxi, MS 39531', zipcode: '39531', service_radius_km: 40 })).toEqual({
            area: 'Biloxi, MS 39531',
            radius: 'Within 25 miles',
        });
        expect(serviceArea({ service_area: 'Gulf Coast', zipcode: '39531', service_radius_km: null })).toEqual({
            area: 'Gulf Coast · 39531',
            radius: null,
        });
    });

    it('falls back to the town the ZIP names when they typed none', () => {
        expect(
            serviceArea({ service_area: null, zipcode: '39531', service_radius_km: 40 }, 'Biloxi, MS 39531'),
        ).toEqual({ area: 'Biloxi, MS 39531', radius: 'Within 25 miles' });
    });
});
