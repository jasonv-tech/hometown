import { navSections, type NavItem } from '@/admin/lib/nav';
import { readSaved, save } from '@/lib/savedChoice';

/** The menu section a path belongs to, by its longest matching item. */
export function sectionOf(path: string): string | undefined {
    let best: { label: string; length: number } | undefined;
    for (const section of navSections) {
        for (const item of section.items) {
            if (isItemActive(item, path) && item.href.length > (best?.length ?? 0)) {
                best = { label: section.label, length: item.href.length };
            }
        }
    }
    return best?.label;
}

/**
 * Pages outside the menu light up the item they belong under, so the menu
 * never opens with every group closed and nothing marked.
 */
const BELONGS_UNDER: [prefix: string, item: string][] = [
    ['/dashboard/v2/customers', '/dashboard/v2/users'],
    ['/dashboard/v2/contractor-availability', '/dashboard/v2/contractor-calendar'],
];

/** Is this the active nav item for the current path? */
export function isItemActive(item: NavItem, currentPath: string): boolean {
    const path = BELONGS_UNDER.find(([prefix]) => currentPath.startsWith(prefix))?.[1] ?? currentPath;
    return item.href === '/dashboard/v2'
        ? path === '/dashboard/v2' || path === '/dashboard/v2/'
        : path.startsWith(item.href);
}

const OPEN_SECTIONS_KEY = 'admin-v2-nav-open';

/** The menu sections this browser left open. Storage can be missing or blocked: then none. */
export function readOpenSections(): Record<string, boolean> {
    try {
        const saved: unknown = JSON.parse(readSaved(OPEN_SECTIONS_KEY) ?? '{}');
        return typeof saved === 'object' && saved !== null ? (saved as Record<string, boolean>) : {};
    } catch {
        return {};
    }
}

/** Not remembered when storage refuses; the menu still works. */
export function writeOpenSection(label: string, open: boolean): void {
    save(OPEN_SECTIONS_KEY, JSON.stringify({ ...readOpenSections(), [label]: open }));
}
