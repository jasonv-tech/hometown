import type { ReactElement, SyntheticEvent } from 'react';
import { ChevronDown, ChevronsUpDown, ChevronUp } from 'lucide-react';
import { cn } from '@/admin/lib/cn';
import { rowOpens } from '@/lib/rowOpens';
import { Checkbox } from '@/admin/ui/checkbox';
import { Skeleton } from '@/admin/ui/skeleton';
import { isActionColumn, type Column, type Selection, type SortDirection } from './types';

const stop = (e: SyntheticEvent): void => {
    e.stopPropagation();
};

const alignOf = (col: { align?: 'left' | 'right' | 'center' }): string | false =>
    (col.align === 'right' && 'text-right') || (col.align === 'center' && 'text-center');

interface Sorting {
    sort: { id: string; direction: SortDirection } | undefined;
    onSortChange: ((id: string, direction: SortDirection) => void) | undefined;
}

function SortIcon({ active, direction }: { active: boolean; direction: SortDirection | undefined }): ReactElement {
    if (!active) return <ChevronsUpDown className="size-3" />;
    return direction === 'asc' ? <ChevronUp className="size-3" /> : <ChevronDown className="size-3" />;
}

function HeaderCell<T>({ col, sorting }: { col: Column<T>; sorting: Sorting }): ReactElement {
    const { sort, onSortChange } = sorting;
    const active = sort?.id === col.key;
    const className = cn('px-4 py-3 whitespace-nowrap', alignOf(col), col.className);
    if (!col.sortable || !onSortChange) {
        return (
            <th className={className}>
                <span className="inline-flex items-center gap-1">{col.header}</span>
            </th>
        );
    }
    return (
        <th
            className={className}
            aria-sort={active ? (sort.direction === 'asc' ? 'ascending' : 'descending') : undefined}
        >
            <button
                type="button"
                onClick={() => {
                    onSortChange(col.key, active && sort.direction === 'asc' ? 'desc' : 'asc');
                }}
                className="inline-flex cursor-pointer items-center gap-1 select-none hover:text-[hsl(var(--v2-fg))]"
            >
                {col.header}
                <SortIcon active={active} direction={sort?.direction} />
            </button>
        </th>
    );
}

interface RowProps<T> {
    row: T;
    columns: Column<T>[];
    onRowClick: ((row: T) => void) | undefined;
    selection: Selection<T> | null;
}

function BodyRow<T>({ row, columns, onRowClick, selection }: RowProps<T>): ReactElement {
    const picked = selection?.has(row) ?? false;
    const opens = onRowClick
        ? rowOpens(() => {
              onRowClick(row);
          })
        : {};
    return (
        <tr
            {...opens}
            className={cn(
                'transition-colors focus-within:bg-[hsl(var(--v2-surface-2))] hover:bg-[hsl(var(--v2-surface-2))]',
                onRowClick && 'cursor-pointer',
                picked && 'bg-[hsl(var(--v2-primary-soft))]',
            )}
        >
            {selection ? (
                <td className="px-4 py-3" onClick={stop} onKeyDown={stop}>
                    <Checkbox
                        checked={picked}
                        onChange={() => {
                            selection.toggle(row);
                        }}
                        aria-label="Select row"
                    />
                </td>
            ) : null}
            {columns.map((col) => (
                <td
                    key={col.key}
                    // A row's own buttons do their job, not the row's.
                    {...(isActionColumn(col) ? { onClick: stop, onKeyDown: stop } : {})}
                    className={cn('px-4 py-3 text-[hsl(var(--v2-fg))]', alignOf(col), col.className)}
                >
                    {col.render(row)}
                </td>
            ))}
        </tr>
    );
}

const LOADING = ['a', 'b', 'c', 'd', 'e'];

interface TableProps<T> {
    columns: Column<T>[];
    rows: T[];
    rowKey: (row: T) => string | number;
    loading: boolean;
    sorting: Sorting;
    onRowClick: ((row: T) => void) | undefined;
    selection: Selection<T> | null;
    allSelected: boolean;
    onToggleAll: () => void;
}

export function WideTable<T>(props: TableProps<T>): ReactElement {
    const { columns, selection } = props;
    return (
        // relative: the visually hidden labels of the cells stay inside, not past the page.
        <div className="relative hidden overflow-x-auto rounded-[var(--v2-radius-lg)] border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-1))] sm:block">
            <table className="w-full text-sm">
                <thead className="border-b border-[hsl(var(--v2-border))] text-left text-xs font-medium text-[hsl(var(--v2-fg-muted))]">
                    <tr>
                        {selection ? (
                            <th className="w-8 px-4 py-3">
                                <Checkbox
                                    checked={props.allSelected}
                                    onChange={props.onToggleAll}
                                    aria-label="Select all"
                                />
                            </th>
                        ) : null}
                        {columns.map((col) => (
                            <HeaderCell key={col.key} col={col} sorting={props.sorting} />
                        ))}
                    </tr>
                </thead>
                <tbody className="divide-y divide-[hsl(var(--v2-border))]">
                    {props.loading
                        ? LOADING.map((key) => (
                              <tr key={key}>
                                  {selection ? (
                                      <td className="px-4 py-3">
                                          <Skeleton className="size-4" />
                                      </td>
                                  ) : null}
                                  {columns.map((col) => (
                                      <td key={col.key} className="px-4 py-3">
                                          <Skeleton className="h-4 w-2/3" />
                                      </td>
                                  ))}
                              </tr>
                          ))
                        : props.rows.map((row) => (
                              <BodyRow
                                  key={props.rowKey(row)}
                                  row={row}
                                  columns={columns}
                                  onRowClick={props.onRowClick}
                                  selection={selection}
                              />
                          ))}
                </tbody>
            </table>
        </div>
    );
}
