import { useState } from 'react';

function toCamel(kebab: string): string {
    return kebab.replace(/-([a-z])/g, (...[, c]: string[]) => (c ?? '').toUpperCase());
}

/** The raw data-* attribute of the page's root, or undefined when there is none. */
function attribute(key: string, roots: string[]): string | undefined {
    for (const id of roots) {
        const el = typeof document === 'undefined' ? null : document.getElementById(id);
        if (el) return el.dataset[toCamel(key)];
    }
    return undefined;
}

function readProp<T>(key: string, fallback: T): T {
    const raw = attribute(key, ['web-app', 'app']);
    if (raw == null || raw === '') return fallback;
    try {
        return JSON.parse(raw) as T;
    } catch {
        return typeof fallback === 'string' ? (raw as T) : fallback;
    }
}

/**
 * A JSON data-* attribute of #web-app, with a typed fallback, so pages never touch the dataset. Read once: a fallback
 * written in place is a new object each render, and an effect that used it rendered again without end.
 */
export function usePageProps<T>(key: string, fallback: T): T {
    const [value] = useState(() => readProp(key, fallback));
    return value;
}

/** A yes/no data-* attribute of #web-app: "1" or "true". */
export function usePageFlag(key: string, fallback = false): boolean {
    const [flag] = useState(() => {
        const raw = attribute(key, ['web-app']);
        return raw == null ? fallback : raw === '1' || raw === 'true';
    });
    return flag;
}
