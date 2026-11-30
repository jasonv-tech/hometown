import { describe, it, expect } from 'vitest';
import { readdirSync, readFileSync, statSync } from 'node:fs';
import { join, relative } from 'node:path';

// Forty files read the token out of the page by hand, one of them through a
// helper of its own, so a change to where Laravel prints it had forty places
// to miss.
const ROOT = join(process.cwd(), 'resources/js');

function sources(dir: string): string[] {
    return readdirSync(dir).flatMap((name) => {
        const path = join(dir, name);
        if (statSync(path).isDirectory()) return sources(path);
        return /\.(tsx?|jsx?)$/.test(name) ? [path] : [];
    });
}

describe('the CSRF token', () => {
    it('is read from the page in one place', () => {
        const readers = sources(ROOT)
            .filter((path) => readFileSync(path, 'utf8').includes('meta[name="csrf-token"]'))
            .map((path) => relative(ROOT, path));

        expect(readers).toEqual(['lib/csrf.ts']);
    });
});
