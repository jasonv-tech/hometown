import type { ReactElement, ReactNode, SyntheticEvent } from 'react';
import * as React from 'react';
import { cn } from '@/admin/lib/cn';
import { rowOpens } from '@/lib/rowOpens';
import { Checkbox } from '@/admin/ui/checkbox';
import { Skeleton } from '@/admin/ui/skeleton';
import { isActionColumn, type Column, type Selection } from './types';

const stop = (e: SyntheticEvent): void => {
    e.stopPropagation();
};

interface ListProps<T> {
    columns: Column<T>[];
    rows: T[];
    rowKey: (row: T) => string | number;
    loading: boolean;
    phoneTitleKey: string | undefined;
    phoneCard: ((row: T) => ReactNode) | undefined;
    onRowClick: ((row: T) => void) | undefined;
    selection: Selection<T> | null;
}

/** Every column but the title as a labelled line. */
function Facts<T>({ columns, row }: { columns: Column<T>[]; row: T }): ReactElement {
    return (
        <dl className="mt-3 space-y-2 text-sm">
            {columns.map((col) => (
                <div key={col.key} className="flex items-start justify-between gap-4">
                    <dt className="shrink-0 text-xs text-[hsl(var(--v2-fg-muted))]">{col.header}</dt>
                    <dd className="min-w-0 text-right text-[hsl(var(--v2-fg))]">{col.render(row)}</dd>
                </div>
            ))}
        </dl>
    );
}

/** The row's buttons on a row of their own at the foot, the same width each, so none covers the name it acts on. */
function Actions<T>({ columns, row }: { columns: Column<T>[]; row: T }): ReactElement {
    return (
        <div
            role="presentation"
            className="mt-3 flex gap-2 border-t border-[hsl(var(--v2-border))] pt-3 [&_a]:h-10 [&_button]:h-10 [&>*]:flex [&>*]:w-full [&>*]:items-center [&>*]:justify-center [&>*]:gap-2 [&>div>*]:flex-1"
            onClick={stop}
            onKeyDown={stop}
        >
            {columns.map((col) => (
                <React.Fragment key={col.key}>{col.render(row)}</React.Fragment>
            ))}
        </div>
    );
}

/** The title takes the card's width; every other column is a labelled line; the buttons go at the foot. */
function cardParts<T>(columns: Column<T>[], titleKey: string | undefined) {
    const title = columns.find((col) => col.key === titleKey) ?? columns.find((col) => !isActionColumn(col));
    return {
        title,
        actions: columns.filter(isActionColumn),
        rest: columns.filter((col) => col !== title && !isActionColumn(col)),
    };
}

function RowCheck<T>({ row, selection }: { row: T; selection: Selection<T> }): ReactElement {
    return (
        <span role="presentation" onClick={stop} onKeyDown={stop} className="pt-0.5">
            <Checkbox
                checked={selection.has(row)}
                onChange={() => {
                    selection.toggle(row);
                }}
                aria-label="Select row"
            />
        </span>
    );
}

/** The page's own card, else the title column. */
function CardTitle<T>({
    row,
    phoneCard,
    title,
}: {
    row: T;
    phoneCard: ((row: T) => ReactNode) | undefined;
    title: Column<T> | undefined;
}): ReactElement {
    if (phoneCard) return <div className="min-w-0 flex-1">{phoneCard(row)}</div>;
    return <div className="min-w-0 flex-1 text-sm font-medium text-[hsl(var(--v2-fg))]">{title?.render(row)}</div>;
}

function Card<T>({ row, props }: { row: T; props: ListProps<T> }): ReactElement {
    const { columns, phoneCard, onRowClick, selection } = props;
    const { title, actions, rest } = cardParts(columns, props.phoneTitleKey);
    const picked = selection?.has(row) ?? false;
    const opens = onRowClick
        ? rowOpens(() => {
              onRowClick(row);
          })
        : {};
    return (
        <li
            {...opens}
            className={cn(
                'relative rounded-[var(--v2-radius-lg)] border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-1))] p-4',
                onRowClick &&
                    'cursor-pointer focus-within:bg-[hsl(var(--v2-surface-2))] active:bg-[hsl(var(--v2-surface-2))]',
                picked && 'border-[hsl(var(--v2-primary))] bg-[hsl(var(--v2-primary-soft))]',
            )}
        >
            <div className="flex items-start gap-3">
                {selection ? <RowCheck row={row} selection={selection} /> : null}
                <CardTitle row={row} phoneCard={phoneCard} title={title} />
            </div>
            {rest.length > 0 && !phoneCard ? <Facts columns={rest} row={row} /> : null}
            {actions.length > 0 ? <Actions columns={actions} row={row} /> : null}
        </li>
    );
}

const LOADING = ['a', 'b', 'c'];

/** Phones: each row is a card, so no column and no action is out of reach. */
export function PhoneList<T>(props: ListProps<T>): ReactElement {
    return (
        <ul className="space-y-2 sm:hidden">
            {props.loading
                ? LOADING.map((key) => (
                      <li
                          key={key}
                          className="space-y-2 rounded-[var(--v2-radius-lg)] border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-1))] p-4"
                      >
                          <Skeleton className="h-4 w-1/2" />
                          <Skeleton className="h-4 w-2/3" />
                      </li>
                  ))
                : props.rows.map((row) => <Card key={props.rowKey(row)} row={row} props={props} />)}
        </ul>
    );
}
