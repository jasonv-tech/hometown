/** What the server says about the visitor and the site, on the page (`data-auth-nav`). */
export interface SiteNav {
    authenticated: boolean;
    dashboard_url?: string;
    /** The wall of finished work has enough on it to link to. */
    show_work?: boolean;
}

/**
 * Read from the React root or from the header slot of a server-rendered page.
 * Missing or unreadable, the visitor is a stranger and the wall is not linked.
 */
export function readSiteNav(): SiteNav {
    if (typeof document === 'undefined') return { authenticated: false };
    const raw = (document.getElementById('site-header') ?? document.getElementById('web-app'))?.dataset['authNav'];
    if (!raw) return { authenticated: false };
    try {
        return JSON.parse(raw) as SiteNav;
    } catch {
        return { authenticated: false };
    }
}

/** The menu without the wall of finished work while it is too empty to show a stranger. */
export function visibleLinks<T extends { href: string }>(links: T[], nav: SiteNav): T[] {
    return nav.show_work ? links : links.filter((link) => link.href !== '/work');
}
