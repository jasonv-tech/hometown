import type { ReactNode } from 'react';
import type { LucideIcon } from 'lucide-react';

export type SortDirection = 'asc' | 'desc';

export interface Column<T> {
    key: string;
    header: string;
    className?: string;
    render: (row: T) => ReactNode;
    sortable?: boolean;
    align?: 'left' | 'right' | 'center';
    csv?: (row: T) => string | number | null | undefined;
}

export interface BulkAction<T> {
    label: string;
    onRun: (rows: T[]) => void | Promise<void>;
    variant?: 'primary' | 'destructive' | 'outline';
}

export interface DataTableProps<T> {
    columns: Column<T>[];
    rows: T[];
    rowKey: (row: T) => string | number;
    meta?: { current_page: number; last_page: number; per_page: number; total: number };
    searchParam?: string;
    /** On phones each row is a card titled by this column; the first column when unset. */
    phoneTitleKey?: string;
    /**
     * On phones, the row's card in the page's own words, in place of the title and a labelled
     * line per column: eight labelled lines made a list of 25 appointments 7,000 px long.
     */
    phoneCard?: (row: T) => ReactNode;
    /** Say what the search looks through: "Search by name or email". */
    searchPlaceholder?: string;
    onSearch?: (q: string) => void;
    /** A click anywhere on a row opens it. The first column carries the row's link, which the keyboard uses. */
    onRowClick?: (row: T) => void;
    emptyTitle?: string;
    emptyDescription?: string;
    emptyIcon?: LucideIcon;
    emptyAction?: ReactNode;
    /** False when the page has a search of its own. */
    searchable?: boolean;
    loading?: boolean;
    toolbar?: ReactNode;
    basePath?: string;
    sort?: { id: string; direction: SortDirection };
    onSortChange?: (id: string, direction: SortDirection) => void;
    bulkActions?: BulkAction<T>[];
    csvFilename?: string;
}

/** A column of the row's own buttons: no header, nothing to export, and a click on it does not open the row. */
export const isActionColumn = <T>(col: Column<T>): boolean => col.key === 'actions' || col.header.trim() === '';

/** The row's selection, when the table has bulk actions. */
export interface Selection<T> {
    has: (row: T) => boolean;
    toggle: (row: T) => void;
}
