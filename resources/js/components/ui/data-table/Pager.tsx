import type { ReactElement } from 'react';
import type { Table } from '@tanstack/react-table';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { Button } from '../button';

/** How many records match, and the page arrows when there is more than one page. */
export function Pager<T>({ table }: { table: Table<T> }): ReactElement | null {
    const pageCount = table.getPageCount();
    const total = table.getFilteredRowModel().rows.length;
    if (pageCount <= 1 && total === 0) return null;
    const pageIndex = table.getState().pagination.pageIndex;
    return (
        <div className="flex items-center justify-between text-xs text-muted-foreground">
            <span className="tabular-nums">
                {total.toLocaleString()} {total === 1 ? 'record' : 'records'}
                {pageCount > 1 ? ` · page ${String(pageIndex + 1)} of ${String(pageCount)}` : ''}
            </span>
            {pageCount > 1 ? (
                <div className="flex items-center gap-2">
                    <Button
                        variant="outline"
                        size="sm"
                        onClick={() => {
                            table.previousPage();
                        }}
                        disabled={!table.getCanPreviousPage()}
                    >
                        <ChevronLeft className="h-4 w-4" />
                        Previous
                    </Button>
                    <Button
                        variant="outline"
                        size="sm"
                        onClick={() => {
                            table.nextPage();
                        }}
                        disabled={!table.getCanNextPage()}
                    >
                        Next
                        <ChevronRight className="h-4 w-4" />
                    </Button>
                </div>
            ) : null}
        </div>
    );
}
