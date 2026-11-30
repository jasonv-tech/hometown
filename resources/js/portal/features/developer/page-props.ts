/** A portal page's props, rendered by the server from its own resources into data-props. */
export function pageProps(raw: string | undefined): Record<string, unknown> | null {
    if (raw === undefined || raw === '') return null;
    const value: unknown = JSON.parse(raw);
    return typeof value === 'object' && value !== null && !Array.isArray(value)
        ? (value as Record<string, unknown>)
        : null;
}
