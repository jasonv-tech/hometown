import type { Column } from './types';

function cellText<T>(col: Column<T>, row: T): string {
    if (col.csv) return String(col.csv(row) ?? '');
    const rendered = col.render(row);
    return typeof rendered === 'string' || typeof rendered === 'number' ? String(rendered) : '';
}

const quoted = (value: string): string => {
    const escaped = value.replace(/"/g, '""');
    return /[",\n]/.test(escaped) ? `"${escaped}"` : escaped;
};

/**
 * Downloads the rows on screen as CSV. Action columns have no header and nothing to export; markup without a csv()
 * exports blank, never "[object Object]".
 */
export function downloadCsv<T>(columns: Column<T>[], rows: T[], filename: string): void {
    const exported = columns.filter((c) => c.header !== '');
    const headers = exported.map((c) => c.header).join(',');
    const lines = rows.map((r) => exported.map((c) => quoted(cellText(c, r))).join(','));
    const url = URL.createObjectURL(new Blob([[headers, ...lines].join('\n')], { type: 'text/csv;charset=utf-8' }));
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    a.click();
    URL.revokeObjectURL(url);
}
