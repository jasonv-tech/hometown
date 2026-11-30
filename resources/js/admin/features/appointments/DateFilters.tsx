import type { ReactElement } from 'react';
import * as React from 'react';
import { router } from '@inertiajs/react';
import { Button } from '@/admin/ui/button';
import { Input } from '@/admin/ui/input';
import type { AppointmentsProps } from './types';

type Query = Partial<Record<'date_from' | 'date_to' | 'include_tests', string | number | undefined>>;

/**
 * One row, as Tasks and Pipeline filter: the word "Scheduled" in place of two labels and an Apply button. The dates
 * apply when a field is left, as Tasks does.
 */
export function DateFilters({ filters }: { filters: AppointmentsProps['filters'] }): ReactElement {
    const [dateFrom, setDateFrom] = React.useState(filters.date_from ?? '');
    const [dateTo, setDateTo] = React.useState(filters.date_to ?? '');
    // The query as the bar holds it, with whatever changed.
    const visit = (changes: Query): void => {
        router.get(
            '/dashboard/v2/appointments',
            {
                q: filters.q,
                status: filters.status,
                date_from: dateFrom || undefined,
                date_to: dateTo || undefined,
                include_tests: filters.include_tests ? 1 : undefined,
                ...changes,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    return (
        <div className="mb-4 flex flex-wrap items-center gap-2">
            <div className="flex w-full items-center gap-2 sm:w-auto">
                <span className="shrink-0 text-xs font-medium text-[hsl(var(--v2-fg-muted))]">Scheduled</span>
                <Input
                    type="date"
                    aria-label="Scheduled from"
                    value={dateFrom}
                    onChange={(e) => {
                        setDateFrom(e.target.value);
                    }}
                    onBlur={() => {
                        visit({ date_from: dateFrom || undefined });
                    }}
                    className="min-w-0 flex-1 sm:w-[150px] sm:flex-none"
                />
                <span className="text-[hsl(var(--v2-fg-subtle))]" aria-hidden>
                    –
                </span>
                <Input
                    type="date"
                    aria-label="Scheduled until"
                    value={dateTo}
                    onChange={(e) => {
                        setDateTo(e.target.value);
                    }}
                    onBlur={() => {
                        visit({ date_to: dateTo || undefined });
                    }}
                    className="min-w-0 flex-1 sm:w-[150px] sm:flex-none"
                />
            </div>
            <Button
                variant={filters.include_tests ? 'primary' : 'outline'}
                onClick={() => {
                    visit({ include_tests: filters.include_tests ? undefined : 1 });
                }}
            >
                {filters.include_tests ? 'Hide test appointments' : 'Show test appointments'}
            </Button>
            {dateFrom || dateTo ? (
                <Button
                    variant="ghost"
                    onClick={() => {
                        setDateFrom('');
                        setDateTo('');
                        visit({ date_from: undefined, date_to: undefined });
                    }}
                >
                    Clear
                </Button>
            ) : null}
        </div>
    );
}
