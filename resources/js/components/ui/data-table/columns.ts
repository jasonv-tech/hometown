import type { ColumnDef, RowData } from '@tanstack/react-table';

declare module '@tanstack/react-table' {
    // eslint-disable-next-line @typescript-eslint/no-unused-vars -- an augmentation repeats the library's type parameters
    interface ColumnMeta<TData extends RowData, TValue> {
        /** Classes for the column's header and cells, such as hiding it on a phone. */
        className?: string;
    }
}

/** A table's columns, each with its own value type, as TanStack types the array. */
// eslint-disable-next-line @typescript-eslint/no-explicit-any -- the value type differs per column
export type Columns<T> = ColumnDef<T, any>[];
