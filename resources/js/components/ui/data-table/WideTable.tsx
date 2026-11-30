import type { ReactElement } from 'react';
import { flexRender, type Header, type Row, type Table } from '@tanstack/react-table';
import type { Columns } from './columns';
import { ArrowUpDown } from 'lucide-react';
import { cn } from '@/lib/utils';
import { rowOpens } from '@/lib/rowOpens';
import Skeleton from '../Skeleton';

function HeaderCell<T>({ header }: { header: Header<T, unknown> }): ReactElement {
    const label = header.isPlaceholder ? null : flexRender(header.column.columnDef.header, header.getContext());
    return (
        <th
            className={cn(
                'h-9 px-3 py-0 text-left text-xs font-medium whitespace-nowrap text-muted-foreground',
                header.column.columnDef.meta?.className,
            )}
        >
            {!header.isPlaceholder && header.column.getCanSort() ? (
                <button
                    type="button"
                    onClick={header.column.getToggleSortingHandler()}
                    className="inline-flex items-center gap-1.5 transition-colors hover:text-foreground"
                >
                    {label}
                    <ArrowUpDown className="h-3 w-3 opacity-70" />
                </button>
            ) : (
                label
            )}
        </th>
    );
}

function BodyRow<T>({ row, onRowClick }: { row: Row<T>; onRowClick: ((row: T) => void) | undefined }): ReactElement {
    const opens = onRowClick
        ? rowOpens(() => {
              onRowClick(row.original);
          })
        : {};
    return (
        <tr
            {...opens}
            className={cn(
                'border-t border-border transition-colors first:border-t-0',
                onRowClick && 'cursor-pointer focus-within:bg-muted/40 hover:bg-muted/40',
            )}
        >
            {row.getVisibleCells().map((cell) => (
                <td key={cell.id} className={cn('px-3 py-2 align-middle', cell.column.columnDef.meta?.className)}>
                    {flexRender(cell.column.columnDef.cell, cell.getContext())}
                </td>
            ))}
        </tr>
    );
}

const LOADING_ROWS = ['a', 'b', 'c', 'd', 'e'];

function LoadingRows<T>({ columns }: { columns: Columns<T> }): ReactElement {
    return (
        <>
            {LOADING_ROWS.map((key) => (
                <tr key={key} className="border-t border-border">
                    {columns.map((c, j) => (
                        <td key={c.id ?? `col-${String(j)}`} className={cn('px-3 py-2.5', c.meta?.className)}>
                            <Skeleton className="h-4 w-full" />
                        </td>
                    ))}
                </tr>
            ))}
        </>
    );
}

export function WideTable<T>({
    table,
    columns,
    loading,
    onRowClick,
    className,
}: {
    table: Table<T>;
    columns: Columns<T>;
    loading: boolean;
    onRowClick: ((row: T) => void) | undefined;
    className: string | undefined;
}): ReactElement {
    return (
        <div className="hidden overflow-hidden rounded-lg border border-border bg-card sm:block">
            <div className="overflow-x-auto">
                <table className={cn('w-full min-w-[640px] text-sm', className)}>
                    <thead className="border-b border-border bg-muted/60">
                        {table.getHeaderGroups().map((hg) => (
                            <tr key={hg.id}>
                                {hg.headers.map((header) => (
                                    <HeaderCell key={header.id} header={header} />
                                ))}
                            </tr>
                        ))}
                    </thead>
                    <tbody>
                        {loading ? (
                            <LoadingRows columns={columns} />
                        ) : (
                            table
                                .getRowModel()
                                .rows.map((row) => <BodyRow key={row.id} row={row} onRowClick={onRowClick} />)
                        )}
                    </tbody>
                </table>
            </div>
        </div>
    );
}
