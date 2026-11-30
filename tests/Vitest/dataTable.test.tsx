import { describe, it, expect, vi, afterEach } from 'vitest';
import { render, screen, fireEvent, cleanup } from '@testing-library/react';
import type { ColumnDef } from '@tanstack/react-table';
import { DataTable } from '@/components/ui/DataTable';
import { present } from './support/present';

// A clickable row was a tab stop with no role or name beside the link in it,
// and an action column sat inside the phone card's list of facts, where a list
// may hold only terms and values.
interface Job {
    id: number;
    customer: string;
    service: string;
}

const columns: ColumnDef<Job>[] = [
    {
        accessorKey: 'customer',
        header: 'Customer',
        cell: ({ row }) => (
            <a href={`/portal/contractor/projects/${String(row.original.id)}`}>{row.original.customer}</a>
        ),
    },
    { accessorKey: 'service', header: 'Service' },
    { id: 'actions', header: '', cell: () => <button type="button">Call</button> },
];

function mount(onRowClick = vi.fn()) {
    render(
        <DataTable
            columns={columns}
            data={[{ id: 1, customer: 'Maria Lopez', service: 'Gate repair' }]}
            onRowClick={onRowClick}
        />,
    );
    return onRowClick;
}

describe('the portal table', () => {
    afterEach(() => {
        cleanup();
    });

    // The phone card and the table row, each still a list item and a row to a screen reader.
    const card = (): HTMLElement =>
        present(
            screen.getAllByRole('listitem').find((item) => item.textContent.includes('Maria Lopez')),
            'the card',
        );
    const row = (): HTMLElement =>
        present(
            screen.getAllByRole('row').find((item) => item.textContent.includes('Maria Lopez')),
            'the row',
        );

    it('is reached from the keyboard through the link in its first cell, one stop per row', () => {
        mount();

        expect(card().hasAttribute('tabindex')).toBe(false);
        expect(row().hasAttribute('tabindex')).toBe(false);
        expect(screen.getAllByRole('link', { name: 'Maria Lopez' }).map((link) => link.getAttribute('href'))).toEqual([
            '/portal/contractor/projects/1',
            '/portal/contractor/projects/1',
        ]);
    });

    it('leaves a click on the row’s link to the link', () => {
        const open = mount();

        screen.getAllByRole('link', { name: 'Maria Lopez' }).forEach((link) => fireEvent.click(link));

        expect(open).not.toHaveBeenCalled();
    });

    // A click on a control inside the row opened the row too, and Cmd-click opened a tab and moved this one.
    it('opens on a click on the row, not on a click on a control in it or with a modifier', () => {
        const open = mount();

        // The button in the phone card and the one in the table row.
        screen.getAllByRole('button', { name: 'Call' }).forEach((button) => fireEvent.click(button));
        fireEvent.click(row(), { metaKey: true });
        expect(open).not.toHaveBeenCalled();

        fireEvent.click(row());
        expect(open).toHaveBeenCalledTimes(1);
    });

    it('keeps the action out of the phone card’s facts', () => {
        mount();
        const facts = card().querySelector('dl');

        expect(facts?.textContent).toContain('Gate repair');
        expect(facts?.querySelector('button')).toBeNull();
        expect(card().querySelector('button')?.textContent).toBe('Call');
    });
});
