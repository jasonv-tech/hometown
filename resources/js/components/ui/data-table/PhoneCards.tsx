import type { ReactElement } from 'react';
import * as React from 'react';
import { flexRender, type Cell, type Row } from '@tanstack/react-table';
import { cn } from '@/lib/utils';
import { rowOpens } from '@/lib/rowOpens';
import Skeleton from '../Skeleton';

/** A column with a text header is a fact on a phone card; one without is an action. */
function hasLabel<T>(cell: Cell<T, unknown>): boolean {
    return typeof cell.column.columnDef.header === 'string' && cell.column.columnDef.header !== '';
}

// A column the page hides on a phone (meta className "hidden sm:…") shows its content elsewhere there, usually under
// the first column; the card skips it too.
const hiddenOnPhone = <T,>(cell: Cell<T, unknown>): boolean =>
    /(^|\s)hidden(\s|$)/.test(cell.column.columnDef.meta?.className ?? '');

const render = <T,>(cell: Cell<T, unknown>): React.ReactNode =>
    flexRender(cell.column.columnDef.cell, cell.getContext());

function Facts<T>({ cells }: { cells: Cell<T, unknown>[] }): ReactElement {
    return (
        <dl className="mt-3 space-y-2 text-sm">
            {cells.map((cell) => (
                <div key={cell.id} className="flex items-start justify-between gap-4">
                    <dt className="shrink-0 text-xs text-muted-foreground">{cell.column.columnDef.header as string}</dt>
                    <dd className="min-w-0 text-right text-foreground">{render(cell)}</dd>
                </div>
            ))}
        </dl>
    );
}

/** The row's buttons; a click or key on them does not also open the row. */
function Actions<T>({ cells }: { cells: Cell<T, unknown>[] }): ReactElement {
    const stop = (e: React.SyntheticEvent): void => {
        e.stopPropagation();
    };
    return (
        <div className="mt-3 flex justify-end gap-2" role="presentation" onClick={stop} onKeyDown={stop}>
            {cells.map((cell) => (
                <React.Fragment key={cell.id}>{render(cell)}</React.Fragment>
            ))}
        </div>
    );
}

function Card<T>({ row, onRowClick }: { row: Row<T>; onRowClick: ((row: T) => void) | undefined }): ReactElement {
    const [first, ...rest] = row.getVisibleCells().filter((cell) => !hiddenOnPhone(cell));
    const facts = rest.filter(hasLabel);
    const actions = rest.filter((cell) => !hasLabel(cell));
    const opens = onRowClick
        ? rowOpens(() => {
              onRowClick(row.original);
          })
        : {};
    return (
        <li
            {...opens}
            className={cn(
                'rounded-xl border border-border bg-card p-4',
                onRowClick && 'cursor-pointer focus-within:bg-muted/40 active:bg-muted/40',
            )}
        >
            {first ? <div className="min-w-0 text-sm font-medium text-foreground">{render(first)}</div> : null}
            {facts.length > 0 ? <Facts cells={facts} /> : null}
            {actions.length > 0 ? <Actions cells={actions} /> : null}
        </li>
    );
}

const LOADING_CARDS = ['a', 'b', 'c'];

/** Phones: one card per row, so no column and no action is out of reach. */
export function PhoneCards<T>({
    rows,
    loading,
    onRowClick,
}: {
    rows: Row<T>[];
    loading: boolean;
    onRowClick: ((row: T) => void) | undefined;
}): ReactElement {
    return (
        <ul className="space-y-2 sm:hidden">
            {loading
                ? LOADING_CARDS.map((key) => (
                      <li key={key} className="space-y-2 rounded-xl border border-border bg-card p-4">
                          <Skeleton className="h-4 w-1/2" />
                          <Skeleton className="h-4 w-2/3" />
                      </li>
                  ))
                : rows.map((row) => <Card key={row.id} row={row} onRowClick={onRowClick} />)}
        </ul>
    );
}
