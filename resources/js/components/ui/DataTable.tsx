import type { ReactElement, ReactNode } from 'react';
import * as React from 'react';
import {
    getCoreRowModel,
    getPaginationRowModel,
    getSortedRowModel,
    getFilteredRowModel,
    useReactTable,
    type FilterFn,
    type SortingState,
    type RowSelectionState,
} from '@tanstack/react-table';
import { Search } from 'lucide-react';
import { cn } from '@/lib/utils';
import { Input } from './input';
import EmptyState from './EmptyState';
import type { Columns } from './data-table/columns';
import { Pager } from './data-table/Pager';
import { PhoneCards } from './data-table/PhoneCards';
import { WideTable } from './data-table/WideTable';

interface DataTableProps<T> {
    columns: Columns<T>;
    data: T[];
    loading?: boolean;
    searchPlaceholder?: string;
    searchableKey?: string;
    /** False when the page searches on the server, over every row, not only the ones loaded. */
    searchable?: boolean;
    pageSize?: number;
    /** A click anywhere on a row opens it. The first column carries the row's link or button, which the keyboard uses. */
    onRowClick?: (row: T) => void;
    emptyTitle?: string;
    emptyDescription?: string;
    emptyIcon?: ReactNode;
    /** The next step when there is nothing yet, such as a button to add the first one. */
    emptyAction?: ReactNode;
    rightActions?: ReactNode;
    className?: string;
    /** Classes for the table itself; its 640px minimum scrolls sideways on a phone. */
    tableClassName?: string;
    enableRowSelection?: boolean;
    onSelectionChange?: (rows: T[]) => void;
}

/** Searches one field of each row instead of every column. */
function filterOn<T>(key: string): FilterFn<T> {
    return (...[row, , value]: Parameters<FilterFn<T>>) => {
        const raw = (row.original as Record<string, unknown>)[key];
        const text = typeof raw === 'string' || typeof raw === 'number' ? String(raw) : '';
        return text.toLowerCase().includes(String(value).toLowerCase());
    };
}

function useTable<T>(props: DataTableProps<T>) {
    const { columns, data, searchableKey, pageSize = 10, enableRowSelection = false, onSelectionChange } = props;
    const [sorting, setSorting] = React.useState<SortingState>([]);
    const [globalFilter, setGlobalFilter] = React.useState('');
    const [rowSelection, setRowSelection] = React.useState<RowSelectionState>({});

    // eslint-disable-next-line react-hooks/incompatible-library -- TanStack Table returns functions the compiler cannot memoize; this component is not compiled
    const table = useReactTable({
        data,
        columns,
        state: { sorting, globalFilter, rowSelection },
        onSortingChange: setSorting,
        onGlobalFilterChange: setGlobalFilter,
        onRowSelectionChange: setRowSelection,
        getCoreRowModel: getCoreRowModel(),
        getSortedRowModel: getSortedRowModel(),
        getPaginationRowModel: getPaginationRowModel(),
        getFilteredRowModel: getFilteredRowModel(),
        enableRowSelection,
        initialState: { pagination: { pageSize } },
        ...(searchableKey ? { globalFilterFn: filterOn<T>(searchableKey) } : {}),
    });

    React.useEffect(() => {
        if (!onSelectionChange) return;
        onSelectionChange(table.getSelectedRowModel().rows.map((r) => r.original));
    }, [rowSelection, onSelectionChange, table]);

    return { table, globalFilter, setGlobalFilter };
}

function Toolbar({
    search,
    onSearch,
    placeholder,
    rightActions,
}: {
    search: string | null;
    onSearch: (value: string) => void;
    placeholder: string;
    rightActions: ReactNode;
}): ReactElement {
    return (
        <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            {search === null ? null : (
                <div className="relative max-w-sm flex-1">
                    <Search className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        value={search}
                        onChange={(e) => {
                            onSearch(e.target.value);
                        }}
                        placeholder={placeholder}
                        className="pl-9"
                    />
                </div>
            )}
            {rightActions ? <div className="flex items-center gap-2">{rightActions}</div> : null}
        </div>
    );
}

export function DataTable<T extends object>(props: DataTableProps<T>): ReactElement {
    const { loading = false, searchable = true, onRowClick, rightActions } = props;
    const { table, globalFilter, setGlobalFilter } = useTable(props);
    const rows = table.getRowModel().rows;

    return (
        <div className={cn('flex flex-col gap-4', props.className)}>
            {searchable || rightActions ? (
                <Toolbar
                    search={searchable ? globalFilter : null}
                    onSearch={setGlobalFilter}
                    placeholder={props.searchPlaceholder ?? 'Search…'}
                    rightActions={rightActions}
                />
            ) : null}
            {!loading && rows.length === 0 ? (
                // Outside the table, whose 640 px minimum would cut the message on a phone.
                <EmptyState
                    title={props.emptyTitle ?? 'Nothing here yet'}
                    description={props.emptyDescription}
                    icon={props.emptyIcon}
                    action={props.emptyAction}
                />
            ) : (
                <>
                    <PhoneCards rows={rows} loading={loading} onRowClick={onRowClick} />
                    <WideTable
                        table={table}
                        columns={props.columns}
                        loading={loading}
                        onRowClick={onRowClick}
                        className={props.tableClassName}
                    />
                </>
            )}
            <Pager table={table} />
        </div>
    );
}
