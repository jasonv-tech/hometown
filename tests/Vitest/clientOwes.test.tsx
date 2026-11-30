import { describe, it, expect, afterEach } from 'vitest';
import { render, screen, cleanup } from '@testing-library/react';

import { OutstandingInvoicesBlock } from '@/components/dashboard/client/OutstandingInvoicesBlock';

// A $200 deposit on a $500 invoice: the pro read $300 still owed, the customer "$500".
describe('what the customer owes', () => {
    afterEach(cleanup);

    it('is what is left after a part paid, beside what the invoice was for', () => {
        render(
            <OutstandingInvoicesBlock
                total={400}
                invoices={[
                    {
                        id: 1,
                        number: 'INV-0001',
                        total: '500.00',
                        owed: 300,
                        due_at: null,
                        status: 'issued',
                        company: { id: 4, name: 'Whitfield Fence & Deck' },
                    },
                    {
                        id: 2,
                        number: 'INV-0002',
                        total: '100.00',
                        owed: 100,
                        due_at: null,
                        status: 'issued',
                        company: { id: 4, name: 'Whitfield Fence & Deck' },
                    },
                ]}
            />,
        );

        const [first, second] = screen.getAllByRole('listitem');
        expect(first?.textContent).toContain('$300 of $500');
        expect(second?.textContent).toContain('$100');
        expect(second?.textContent).not.toContain(' of ');
    });
});
