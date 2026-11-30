/** The change in percent, or null when the period before had nothing: from $0, any amount is not "+100%". */
export function pctChange(current: number, prev: number): number | null {
    if (prev === 0) return null;
    return Math.round(((current - prev) / prev) * 100);
}
