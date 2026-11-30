import React from 'react';
import { describe, it, expect, vi, afterEach } from 'vitest';
import { render, screen, fireEvent, cleanup } from '@testing-library/react';

vi.mock('@inertiajs/react', () => ({
    router: { get: vi.fn() },
    Link: ({ children, ...props }: { children: React.ReactNode }) => <a {...props}>{children}</a>,
}));

import { SegmentedControl } from '@/admin/ui/segmented-control';
import { DataTable, type Column } from '@/admin/patterns/data-table';
import { AppointmentRow } from '@/admin/patterns/appointment-list';

// The panel works from a keyboard too: a filter answers the arrow keys, and a
// row is one tab stop, on the link in its first cell.

describe('a segmented filter', () => {
    afterEach(() => {
        cleanup();
    });

    function mount(onChange = vi.fn<(value: string) => void>()) {
        render(
            <SegmentedControl
                aria-label="Range"
                value="30"
                onChange={onChange}
                options={[
                    { value: '7', label: '7 days' },
                    { value: '30', label: '30 days' },
                    { value: '90', label: '90 days' },
                ]}
            />,
        );
        return onChange;
    }

    it('is one tab stop, on the chosen option', () => {
        mount();
        const radios = screen.getAllByRole('radio');

        expect(radios.map((radio) => radio.getAttribute('tabindex'))).toEqual(['-1', '0', '-1']);
        expect(radios[1]?.getAttribute('aria-checked')).toBe('true');
    });

    it('moves with the arrows, wraps around, and jumps with Home and End', () => {
        const onChange = mount();
        const chosen = screen.getByRole('radio', { name: '30 days' });

        fireEvent.keyDown(chosen, { key: 'ArrowRight' });
        fireEvent.keyDown(chosen, { key: 'ArrowLeft' });
        fireEvent.keyDown(screen.getByRole('radio', { name: '7 days' }), { key: 'ArrowLeft' });
        fireEvent.keyDown(chosen, { key: 'Home' });
        fireEvent.keyDown(chosen, { key: 'End' });

        expect(onChange.mock.calls.map(([value]) => value)).toEqual(['90', '7', '90', '7', '90']);
    });
});

describe('a panel table row', () => {
    afterEach(() => {
        cleanup();
    });

    interface Pro {
        id: number;
        name: string;
        city: string;
    }
    const columns: Column<Pro>[] = [
        {
            key: 'name',
            header: 'Name',
            render: (row) => <a href={`/dashboard/v2/contractors/${String(row.id)}`}>{row.name}</a>,
        },
        { key: 'city', header: 'City', render: (row) => row.city },
        { key: 'actions', header: '', render: () => <button type="button">Suspend</button> },
    ];
    const pro = { id: 1, name: 'Whitfield Fence & Deck', city: 'Biloxi' };

    function mount(open = vi.fn()) {
        render(
            <DataTable columns={columns} rows={[pro]} rowKey={(row) => row.id} onRowClick={open} searchable={false} />,
        );
        return open;
    }

    // A focusable row with no role or name was a second stop beside the link in it.
    it('is reached through its link, not as a stop of its own', () => {
        mount();

        expect(document.querySelectorAll('tr[tabindex], li[tabindex]')).toHaveLength(0);
        expect(screen.getAllByRole('link', { name: 'Whitfield Fence & Deck' })[0]?.getAttribute('href')).toBe(
            '/dashboard/v2/contractors/1',
        );
    });

    it('opens on a click anywhere else on the row, and leaves its link and buttons to themselves', () => {
        const open = mount();

        screen.getAllByRole('link', { name: 'Whitfield Fence & Deck' }).forEach((link) => fireEvent.click(link));
        screen.getAllByRole('button', { name: 'Suspend' }).forEach((button) => fireEvent.click(button));
        expect(open).not.toHaveBeenCalled();

        const biloxi = screen.getAllByText('Biloxi')[1];
        if (biloxi === undefined) throw new Error('The second Biloxi cell is missing.');
        fireEvent.click(biloxi);
        expect(open).toHaveBeenCalledWith(pro);
    });
});

// A row of appointments had two links to the same page, the number and the service: two stops each.
describe('an appointment row', () => {
    afterEach(() => {
        cleanup();
    });

    it('is one tab stop, on the service', () => {
        render(
            <ul>
                <AppointmentRow id={19} service="Gate repair" when="Tue 2:00 PM" end={null} />
            </ul>,
        );

        const stops = Array.from(document.querySelectorAll('a')).filter((a) => a.tabIndex >= 0);
        expect(stops.map((a) => a.textContent)).toEqual(['Gate repair']);
    });
});
