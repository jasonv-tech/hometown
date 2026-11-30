/** The badge color for a call draft's status, and for the appointment it became. */
export function statusTone(status: string): 'success' | 'warning' | 'destructive' | 'neutral' {
    if (status === 'converted') return 'success';
    if (status === 'discarded') return 'destructive';
    if (status === 'pending') return 'warning';
    return 'neutral';
}
