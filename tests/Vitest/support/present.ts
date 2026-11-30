/** The value a test needs to be there; fails the test, naming what was missing, when it is not. */
export function present<T>(value: T | null | undefined, what: string): T {
    if (value === null || value === undefined) throw new Error(`${what} is missing`);
    return value;
}
