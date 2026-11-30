import { describe, it, expect, afterEach } from 'vitest';
import { render, cleanup } from '@testing-library/react';
import { MissingList } from '@/admin/patterns/missing-list';

// The queue wrote "service area, ZIP code, trade", the pro's page "Service area, ZIP / code, Trade".
describe('what a pro still lacks, in the panel', () => {
    afterEach(cleanup);

    it('writes each item as in a sentence, whole', () => {
        const { container } = render(
            <p>
                <MissingList items={['Service area', 'ZIP code', 'Trade']} />
            </p>,
        );
        expect(container.textContent).toBe('service area, ZIP code, trade');
        expect(container.querySelectorAll('span.whitespace-nowrap')).toHaveLength(3);
    });

    it('joins the last with "and" inside a sentence', () => {
        const { container } = render(
            <p>
                <MissingList items={['Service area', 'ZIP code', 'Trade']} sentence />
            </p>,
        );
        expect(container.textContent).toBe('service area, ZIP code and trade');
    });
});
