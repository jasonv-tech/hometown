import type { ReactElement } from 'react';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';

/** The page reloads for the period picked: it is read on the server, from ?period=. */
const setPeriod = (next: string): void => {
    const url = new URL(window.location.href);
    url.searchParams.set('period', next);
    window.location.href = url.toString();
};

/** The span a report page covers: the last week, month or quarter, or the year so far. */
export function PeriodPicker({ period }: { period: string }): ReactElement {
    return (
        <Select value={period} onValueChange={setPeriod}>
            <SelectTrigger className="w-[160px]">
                <SelectValue />
            </SelectTrigger>
            <SelectContent>
                <SelectItem value="7d">Last 7 days</SelectItem>
                <SelectItem value="30d">Last 30 days</SelectItem>
                <SelectItem value="90d">Last 90 days</SelectItem>
                <SelectItem value="ytd">Year to date</SelectItem>
            </SelectContent>
        </Select>
    );
}
