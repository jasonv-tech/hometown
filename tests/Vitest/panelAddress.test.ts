import { describe, it, expect } from 'vitest';
import { noStreetYet } from '@/admin/lib/address';

// A job with no street showed "39507 · no street yet" under the customer's saved address:
// a bare ZIP, where the job's own address already read "ZIP 39507".
describe('a job with no street, in the panel', () => {
    it('names the place as the server words it', () => {
        expect(noStreetYet('ZIP 39507', { zipcode: '39507' })).toBe('ZIP 39507 · no street yet');
        expect(noStreetYet('Biloxi, MS 39531')).toBe('Biloxi, MS 39531 · no street yet');
    });

    it('falls back to what the saved address has, and says when there is nothing', () => {
        expect(noStreetYet(null, { city: 'Biloxi', state: 'MS', zipcode: '39531' })).toBe(
            'Biloxi, MS 39531 · no street yet',
        );
        expect(noStreetYet(null, {})).toBe('No address · no street yet');
    });
});
