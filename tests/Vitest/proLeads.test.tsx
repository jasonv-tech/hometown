import React from 'react';
import { describe, it, expect, afterEach, vi } from 'vitest';
import { render, screen, cleanup } from '@testing-library/react';

vi.mock('@/components/layouts/PageShell', () => ({
    PageShell: ({ children, actions }: { children: React.ReactNode; actions?: React.ReactNode }) => (
        <div>
            <header>{actions}</header>
            {children}
        </div>
    ),
}));

import ContractorLeads from '@/web/pages/v2/ContractorLeads';

const LEAD = {
    id: 3,
    company_id: 1,
    customer_id: null,
    first_name: 'Dana',
    last_name: 'Reyes',
    full_name: 'Dana Reyes',
    email: null,
    phone_e164: '+12285550143',
    service_type: 'Gate repair',
    description: null,
    budget_hint: null,
    zipcode: '39531',
    status: 'new',
    status_label: 'New',
    status_color: 'blue',
    score: null,
    source: 'booking_page',
    assigned_user_id: null,
    converted_to_deal_id: null,
    created_at: '2026-09-26T15:00:00+00:00',
    updated_at: '2026-09-26T15:00:00+00:00',
};

function mount(leads: Record<string, unknown[]>) {
    document.body.innerHTML = '';
    const root = document.createElement('div');
    root.id = 'web-app';
    root.dataset['leads'] = JSON.stringify(leads);
    document.body.appendChild(root);
    return render(<ContractorLeads user={null} profileContext={null} />, { container: root });
}

// An empty Leads page offered "New lead" twice, in two sizes: in the header and in the empty state.
describe('the pro’s leads', () => {
    afterEach(cleanup);

    it('offers a new lead once when there are none', () => {
        mount({});

        expect(screen.getByText('No leads yet')).toBeTruthy();
        expect(screen.getAllByRole('button', { name: /New lead/ })).toHaveLength(1);
    });

    it('keeps it in the header once there are leads', () => {
        mount({ new: [LEAD] });

        expect(screen.queryByText('No leads yet')).toBeNull();
        const buttons = screen.getAllByRole('button', { name: /New lead/ });
        expect(buttons).toHaveLength(1);
        expect(buttons[0]?.closest('header')).not.toBeNull();
    });
});
