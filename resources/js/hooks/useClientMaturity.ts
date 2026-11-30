export type ClientMaturity = 'new' | 'active' | 'power';

/** New with no finished job, active from the first, power from the fifth. */
export function clientMaturity(completed: number): ClientMaturity {
    if (completed >= 5) return 'power';
    if (completed >= 1) return 'active';
    return 'new';
}
