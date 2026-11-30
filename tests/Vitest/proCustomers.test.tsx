import React from 'react';
import { describe, it, expect, afterEach, vi } from 'vitest';
import { render, screen, cleanup, fireEvent, within } from '@testing-library/react';

vi.mock('@/components/layouts/PageShell', () => ({
    PageShell: ({ children, actions }: { children: React.ReactNode; actions?: React.ReactNode }) => (
        <div>
            <header>{actions}</header>
            {children}
        </div>
    ),
}));

import ContractorCustomersV2 from '@/web/pages/v2/ContractorCustomers';

const EMPTY_PAGE = { data: [], current_page: 1, last_page: 1, per_page: 25, total: 0, from: null, to: null };
const MARK = {
    user_id: 7,
    name: 'Mark Ellis',
    email: 'mark@example.test',
    phone: '+12285550188',
    jobs: 2,
    job_id: 41,
    next_job_at: '2026-10-02T15:00:00+00:00',
    last_job_at: '2026-09-22T15:00:00+00:00',
    work_done_cents: 35000,
    ahead: true,
};

function mount(data: Record<string, unknown>) {
    document.body.innerHTML = '';
    const root = document.createElement('div');
    root.id = 'web-app';
    for (const [key, value] of Object.entries(data)) root.dataset[key] = JSON.stringify(value);
    document.body.appendChild(root);
    return render(<ContractorCustomersV2 user={null} profileContext={null} />, { container: root });
}

// "Everyone you have worked for" left out everyone who booked through Homie, and said "Work done $0".
// Then it left out who the pro scheduled from the app: a customer with an account is theirs whoever booked.
describe('the pro’s customers', () => {
    afterEach(cleanup);

    it('lists the customers with an account, each opening their next job', () => {
        mount({
            customers: EMPTY_PAGE,
            stats: { total: 1, booked: 1, avg_health: null, work_done_cents: 35000 },
            withAnAccount: [MARK],
        });

        expect(screen.getByText('Customers with an account')).toBeTruthy();
        const row = screen.getByRole('link', { name: /Mark Ellis/ });
        expect(row.getAttribute('href')).toBe('/portal/contractor/projects/41');
        expect(row.textContent).toContain('$350');
        expect(row.textContent).toContain('2 jobs · next Oct 2');
        // The book is empty, not the customers.
        expect(screen.getByText('No other customers yet')).toBeTruthy();
        expect(screen.queryByText('No customers yet')).toBeNull();
        // One way to add a customer: the header's, not a second button in the empty book.
        expect(screen.getAllByRole('button', { name: /Add .*customer/ }).map((b) => b.textContent)).toEqual([
            'Add customer',
        ]);
    });

    it('says there are no customers only when nobody booked either', () => {
        mount({
            customers: EMPTY_PAGE,
            stats: { total: 0, booked: 0, avg_health: null, work_done_cents: 0 },
            withAnAccount: [],
        });

        expect(screen.getByText('No customers yet')).toBeTruthy();
        expect(screen.queryByText('Customers with an account')).toBeNull();
        // One way to add the first, and no filters or search over an empty page (as on Leads).
        expect(screen.getAllByRole('button', { name: /customer/i }).map((b) => b.textContent)).toEqual([
            'Add your first customer',
        ]);
        expect(screen.queryByRole('searchbox')).toBeNull();
        expect(screen.queryByRole('button', { name: 'Not booked yet' })).toBeNull();
        // Nor four zeros above it.
        expect(screen.queryByText('With a job booked')).toBeNull();
    });

    // With only "Lost" chosen and nobody in it, the page spoke of a search nobody typed.
    it('says a stage has nobody in it, and offers everyone back', () => {
        mount({
            customers: EMPTY_PAGE,
            stats: { total: 3, booked: 1, avg_health: null, work_done_cents: 0 },
            withAnAccount: [],
            filters: { lifecycle_stage: 'churned' },
        });

        expect(screen.getByText('No customers in “Lost”')).toBeTruthy();
        expect(screen.getByRole('link', { name: 'Show all customers' }).getAttribute('href')).toBe(
            '/portal/contractor/customers',
        );
        expect(screen.queryByText('No customers match')).toBeNull();
    });

    // Customers said $1,390 of work done and the home page $1,740: the $350 was a job with no customer on file.
    it('says under the work done what no customer on the page is credited with', () => {
        mount({
            customers: EMPTY_PAGE,
            stats: {
                total: 1,
                booked: 1,
                avg_health: null,
                work_done_cents: 139000,
                work_not_on_file: { cents: 35000, jobs: 1 },
            },
            withAnAccount: [MARK],
        });

        expect(screen.getByText('$1,390')).toBeTruthy();
        expect(screen.getByText('Plus $350 from 1 job with no customer on file')).toBeTruthy();
    });
});

describe('the pro’s customers, adding one', () => {
    afterEach(cleanup);

    // An empty first name only raised a toast, which on a phone covered the very field it was about.
    it('says under the field that the first name is missing, and puts the cursor there', () => {
        mount({
            customers: EMPTY_PAGE,
            stats: { total: 0, booked: 0, avg_health: null, work_done_cents: 0 },
            withAnAccount: [],
        });

        fireEvent.click(screen.getByRole('button', { name: 'Add your first customer' }));
        const add = screen.getAllByRole('button', { name: 'Add customer' }).at(-1);
        expect(add).toBeDefined();
        if (add) fireEvent.click(add);

        const field = screen.getByLabelText('First name');
        expect(screen.getByRole('alert').textContent).toBe('Add a first name.');
        expect(field.getAttribute('aria-invalid')).toBe('true');
        expect(field.getAttribute('aria-describedby')).toBe('c-first-name-error');
        expect(document.activeElement).toBe(field);
    });

    // "(601) 555-2004" as the name, and again in Phone on the same row.
    it('gives a number once when it is the customer’s only name', () => {
        const row = (id: number, fields: Record<string, unknown>) => ({
            id,
            company_id: 1,
            customer_id: null,
            first_name: null,
            last_name: null,
            full_name: null,
            email: null,
            phone_e164: null,
            lifecycle_stage: 'lead',
            lifecycle_label: 'Not booked yet',
            health_score: null,
            work_done_cents: 0,
            ...fields,
        });
        mount({
            customers: {
                ...EMPTY_PAGE,
                total: 2,
                data: [
                    row(1, { phone_e164: '+16015552004' }),
                    row(2, { first_name: 'Jane', full_name: 'Jane Porter', phone_e164: '+16015550147' }),
                ],
            },
            stats: { total: 2, booked: 0, avg_health: null, work_done_cents: 0 },
            withAnAccount: [],
        });

        // The table, on a computer: the phone's card list names the row the same way.
        const table = within(screen.getByRole('table'));
        expect(table.getAllByText('(601) 555-2004')).toHaveLength(1);
        expect(table.getAllByText('(601) 555-0147')).toHaveLength(1);
    });

    // Named by their numbers, a page of customers had a Phone column of dashes only.
    it('leaves out the Phone column when every number on the page is a name', () => {
        const row = (id: number, phone: string) => ({
            id,
            company_id: 1,
            customer_id: null,
            first_name: null,
            last_name: null,
            full_name: null,
            email: null,
            phone_e164: phone,
            lifecycle_stage: 'lead',
            lifecycle_label: 'Not booked yet',
            health_score: null,
            work_done_cents: 0,
        });
        mount({
            customers: { ...EMPTY_PAGE, total: 2, data: [row(1, '+16015552004'), row(2, '+16015552003')] },
            stats: { total: 2, booked: 0, avg_health: null, work_done_cents: 0 },
            withAnAccount: [],
        });

        expect(within(screen.getByRole('table')).queryByText('Phone')).toBeNull();
        expect(within(screen.getByRole('table')).getByText('(601) 555-2004')).toBeTruthy();
    });
});

describe('the pro’s customers, work done', () => {
    afterEach(cleanup);

    // In the book, the same job read "$0", and $1,390 read as all the work done for someone with a job unpriced.
    it('says what a customer in the book has with no price yet, beside the work done', () => {
        const row = (id: number, name: string, cents: number, unpriced: number) => ({
            id,
            company_id: 1,
            customer_id: null,
            first_name: name,
            last_name: null,
            full_name: name,
            email: null,
            phone_e164: null,
            lifecycle_stage: 'customer',
            lifecycle_label: 'Past customer',
            health_score: null,
            work_done_cents: cents,
            unpriced,
        });
        mount({
            customers: { ...EMPTY_PAGE, total: 2, data: [row(1, 'Nina Hale', 0, 1), row(2, 'Test Client', 139000, 1)] },
            stats: { total: 3, booked: 0, avg_health: null, work_done_cents: 174000, unpriced_jobs: 3 },
            withAnAccount: [{ ...MARK, unpriced: 1 }],
        });
        // A row with an account says it on its jobs line, and keeps two lines like the rest.
        expect(screen.getByRole('link', { name: /Mark Ellis/ }).textContent).toContain(
            '2 jobs, 1 with no price yet · next Oct 2',
        );

        const table = within(screen.getByRole('table'));
        expect(table.getByRole('row', { name: /Nina Hale/ }).textContent).toContain('No price yet');
        expect(table.getByRole('row', { name: /Nina Hale/ }).textContent).not.toContain('$0');
        expect(table.getByRole('row', { name: /Test Client/ }).textContent).toContain('$1,3901 job with no price yet');
    });

    // A finished job with no price read "$0" in Customers while the home said it had no price yet.
    it('says a finished job has no price yet rather than $0', () => {
        mount({
            customers: EMPTY_PAGE,
            stats: {
                total: 1,
                booked: 0,
                avg_health: null,
                work_done_cents: 0,
                work_not_on_file: { cents: 0, jobs: 0 },
                unpriced_jobs: 1,
            },
            withAnAccount: [{ ...MARK, jobs: 1, work_done_cents: 0, unpriced: 1, ahead: false, next_job_at: null }],
        });

        expect(screen.getByRole('link', { name: /Mark Ellis/ }).textContent).toContain('No price yet');
        expect(screen.getByText('1 finished job has no price yet')).toBeTruthy();
    });

    it('says nothing more when every job has its customer', () => {
        mount({
            customers: EMPTY_PAGE,
            stats: {
                total: 1,
                booked: 1,
                avg_health: null,
                work_done_cents: 35000,
                work_not_on_file: { cents: 0, jobs: 0 },
            },
            withAnAccount: [MARK],
        });

        expect(screen.queryByText(/no customer on file/)).toBeNull();
    });
});
