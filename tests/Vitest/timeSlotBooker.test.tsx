import { describe, it, expect, afterEach } from 'vitest';
import { render, screen, cleanup } from '@testing-library/react';
import TimeSlotBooker from '@/components/chat/TimeSlotBooker';

const TIMES = [{ time_label: 'Wed Sep 30, 8:00 AM', start: '2026-09-30T08:00:00-05:00' }];

describe('the pro on the times card', () => {
    afterEach(cleanup);

    it('shows the engine’s range for labor', () => {
        render(
            <TimeSlotBooker
                times={TIMES}
                contractor={{
                    company_name: 'Whitfield Fence & Deck',
                    packages: [{ price: 100, price_range: '$150-$200' }],
                }}
                onSelect={() => undefined}
            />,
        );

        expect(screen.getByText('$150–$200 for labor')).toBeTruthy();
    });

    it('shows no price when the engine has none', () => {
        render(
            <TimeSlotBooker
                times={TIMES}
                contractor={{ company_name: 'Whitfield Fence & Deck', packages: [{ price: 100 }] }}
                onSelect={() => undefined}
            />,
        );

        expect(screen.getByText('Whitfield Fence & Deck')).toBeTruthy();
        expect(screen.queryByText(/\$/)).toBeNull();
    });

    // The older chat sends bare times: each reads in Mississippi time, and one that cannot be read is left out.
    it('reads bare times where the job is, and drops one it cannot read', () => {
        render(
            <TimeSlotBooker
                times={['2026-09-30T13:00:00Z', 'soon']}
                contractor={{ company_name: 'Whitfield Fence & Deck' }}
                onSelect={() => undefined}
            />,
        );

        expect(screen.getByText('Wed, Sep 30, 8:00 AM')).toBeTruthy();
        expect(screen.queryByText('soon')).toBeNull();
    });
});
