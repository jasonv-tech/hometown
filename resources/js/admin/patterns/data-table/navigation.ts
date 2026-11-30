import { router } from '@inertiajs/react';

// The filters already in the address (dates, status, category) stay on when searching or paging; a new search starts
// again at page 1.
const currentQuery = (): Record<string, string> => Object.fromEntries(new URLSearchParams(window.location.search));

export function searchTo(basePath: string, param: string, query: string): void {
    const rest = currentQuery();
    delete rest['page'];
    router.get(basePath, { ...rest, [param]: query }, { preserveState: true, preserveScroll: true, replace: true });
}

export function pageTo(basePath: string, page: number): void {
    router.get(
        basePath,
        { ...currentQuery(), page },
        { preserveState: true, preserveScroll: true, only: [], replace: true },
    );
}
