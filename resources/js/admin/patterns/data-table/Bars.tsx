import type { ReactElement, ReactNode } from 'react';
import { ChevronLeft, ChevronRight, Download, Search } from 'lucide-react';
import { Input } from '@/admin/ui/input';
import { Button } from '@/admin/ui/button';
import type { BulkAction } from './types';

interface ToolbarProps {
    searchable: boolean;
    query: string;
    onQuery: (q: string) => void;
    onSearch: () => void;
    placeholder: string;
    toolbar: ReactNode;
    onExport: (() => void) | null;
}

export function Toolbar({
    searchable,
    query,
    onQuery,
    onSearch,
    placeholder,
    toolbar,
    onExport,
}: ToolbarProps): ReactElement {
    return (
        <div className="flex flex-wrap items-center gap-3">
            {searchable ? (
                <div className="relative min-w-[12rem] flex-1">
                    <Search className="absolute top-1/2 left-3 size-3.5 -translate-y-1/2 text-[hsl(var(--v2-fg-subtle))]" />
                    <Input
                        value={query}
                        onChange={(e) => {
                            onQuery(e.target.value);
                        }}
                        onKeyDown={(e) => {
                            if (e.key === 'Enter') onSearch();
                        }}
                        placeholder={placeholder}
                        aria-label={placeholder}
                        className="pl-9"
                    />
                </div>
            ) : null}
            {toolbar}
            {onExport ? (
                <Button variant="outline" onClick={onExport} className={searchable ? undefined : 'ml-auto'}>
                    <Download className="size-3.5" /> CSV
                </Button>
            ) : null}
        </div>
    );
}

export function BulkBar<T>({
    actions,
    selected,
    onDone,
}: {
    actions: BulkAction<T>[];
    selected: T[];
    onDone: () => void;
}): ReactElement {
    return (
        <div className="flex items-center gap-3 rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-primary-soft))] px-4 py-2 text-sm">
            <span className="font-medium text-[hsl(var(--v2-fg))]">{selected.length} selected</span>
            {actions.map((action) => (
                <Button
                    key={action.label}
                    size="sm"
                    variant={action.variant ?? 'primary'}
                    onClick={() => {
                        void action.onRun(selected);
                        onDone();
                    }}
                >
                    {action.label}
                </Button>
            ))}
            <Button size="sm" variant="ghost" className="ml-auto" onClick={onDone}>
                Clear
            </Button>
        </div>
    );
}

export function Pager({
    shown,
    meta,
    onPage,
}: {
    shown: number;
    meta: { current_page: number; last_page: number; total: number };
    onPage: (page: number) => void;
}): ReactElement {
    return (
        <div className="flex items-center justify-between text-xs text-[hsl(var(--v2-fg-muted))]">
            <span>
                Showing {shown} of {meta.total}
            </span>
            <div className="flex items-center gap-2">
                <Button
                    variant="ghost"
                    size="icon-sm"
                    disabled={meta.current_page <= 1}
                    onClick={() => {
                        onPage(meta.current_page - 1);
                    }}
                    aria-label="Previous page"
                >
                    <ChevronLeft className="size-4" />
                </Button>
                <span>
                    {meta.current_page} / {meta.last_page}
                </span>
                <Button
                    variant="ghost"
                    size="icon-sm"
                    disabled={meta.current_page >= meta.last_page}
                    onClick={() => {
                        onPage(meta.current_page + 1);
                    }}
                    aria-label="Next page"
                >
                    <ChevronRight className="size-4" />
                </Button>
            </div>
        </div>
    );
}
