import type { ReactElement } from 'react';
import * as React from 'react';
import { EmptyState } from '@/admin/patterns/empty-state';
import { BulkBar, Pager, Toolbar } from './data-table/Bars';
import { downloadCsv } from './data-table/csv';
import { pageTo, searchTo } from './data-table/navigation';
import { PhoneList } from './data-table/PhoneList';
import type { DataTableProps, Selection } from './data-table/types';
import { WideTable } from './data-table/WideTable';

export type { Column, DataTableProps } from './data-table/types';

/** The rows picked for a bulk action, by key. */
function useSelection<T>(rows: T[], rowKey: (row: T) => string | number) {
    const [selected, setSelected] = React.useState<Set<string | number>>(() => new Set());
    const selectedRows = React.useMemo(() => rows.filter((r) => selected.has(rowKey(r))), [rows, selected, rowKey]);
    const allSelected = rows.length > 0 && selectedRows.length === rows.length;
    const selection: Selection<T> = {
        has: (row) => selected.has(rowKey(row)),
        toggle: (row) => {
            const key = rowKey(row);
            const next = new Set(selected);
            if (next.has(key)) next.delete(key);
            else next.add(key);
            setSelected(next);
        },
    };
    return {
        selection,
        selectedRows,
        allSelected,
        toggleAll: () => {
            setSelected(allSelected ? new Set() : new Set(rows.map(rowKey)));
        },
        clear: () => {
            setSelected(new Set());
        },
    };
}

function Header<T>({
    props,
    picked,
}: {
    props: DataTableProps<T>;
    picked: ReturnType<typeof useSelection<T>>;
}): ReactElement {
    const { rows, searchable = true, toolbar, bulkActions } = props;
    const [query, setQuery] = React.useState('');
    const search = (): void => {
        if (props.onSearch) props.onSearch(query);
        else if (props.basePath) searchTo(props.basePath, props.searchParam ?? 'q', query);
    };
    const exportCsv = (): void => {
        downloadCsv(props.columns, rows, props.csvFilename ?? 'export.csv');
    };
    return (
        <>
            {searchable || toolbar || rows.length > 0 ? (
                <Toolbar
                    searchable={searchable}
                    query={query}
                    onQuery={setQuery}
                    onSearch={search}
                    placeholder={props.searchPlaceholder ?? 'Search…'}
                    toolbar={toolbar}
                    onExport={rows.length > 0 ? exportCsv : null}
                />
            ) : null}
            {picked.selectedRows.length > 0 && bulkActions && bulkActions.length > 0 ? (
                <BulkBar actions={bulkActions} selected={picked.selectedRows} onDone={picked.clear} />
            ) : null}
        </>
    );
}

export function DataTable<T>(props: DataTableProps<T>): ReactElement {
    const { columns, rows, rowKey, meta, loading = false, onRowClick, basePath } = props;
    const picked = useSelection(rows, rowKey);
    const selection = props.bulkActions && props.bulkActions.length > 0 ? picked.selection : null;
    return (
        <div className="space-y-3">
            <Header props={props} picked={picked} />
            {!loading && rows.length === 0 ? (
                <EmptyState
                    icon={props.emptyIcon}
                    title={props.emptyTitle ?? 'Nothing to show'}
                    description={props.emptyDescription}
                    action={props.emptyAction}
                />
            ) : (
                <>
                    <PhoneList
                        columns={columns}
                        rows={rows}
                        rowKey={rowKey}
                        loading={loading}
                        phoneTitleKey={props.phoneTitleKey}
                        phoneCard={props.phoneCard}
                        onRowClick={onRowClick}
                        selection={selection}
                    />
                    <WideTable
                        columns={columns}
                        rows={rows}
                        rowKey={rowKey}
                        loading={loading}
                        sorting={{ sort: props.sort, onSortChange: props.onSortChange }}
                        onRowClick={onRowClick}
                        selection={selection}
                        allSelected={picked.allSelected}
                        onToggleAll={picked.toggleAll}
                    />
                </>
            )}
            {meta && meta.last_page > 1 ? (
                <Pager
                    shown={rows.length}
                    meta={meta}
                    onPage={(page) => {
                        if (basePath) pageTo(basePath, page);
                    }}
                />
            ) : null}
        </div>
    );
}
