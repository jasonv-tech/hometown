/**
 * A choice kept in the browser (a theme, for one). Storage can refuse: a
 * private window, blocked site data. Then the page goes on without it, as if
 * nothing was saved, instead of failing to render.
 */
export function readSaved(key: string): string | null {
    try {
        return window.localStorage.getItem(key);
    } catch {
        return null;
    }
}

export function save(key: string, value: string): void {
    try {
        window.localStorage.setItem(key, value);
    } catch {
        // Not kept: the choice lasts until the page closes.
    }
}

export function forget(key: string): void {
    try {
        window.localStorage.removeItem(key);
    } catch {
        // Nothing was kept, or it can't be reached: either way it is gone for this page.
    }
}
