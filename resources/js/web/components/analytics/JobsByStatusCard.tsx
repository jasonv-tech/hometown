import type { ReactElement } from 'react';
import type { EChartsOption } from 'echarts';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { ChartCard } from '@/components/ui/ChartCard';
import { cn } from '@/lib/utils';
import { onlyState, type JobsByStatus } from './analyticsData';

/** The jobs in the period by where they stand. One state is a number, not a chart: a single full-width bar said nothing. */
export function JobsByStatusCard({
    jobsByStatus,
    option,
    className,
}: {
    jobsByStatus: JobsByStatus;
    option: EChartsOption;
    className?: string;
}): ReactElement {
    const states = Object.keys(jobsByStatus);
    const [only] = states;
    if (states.length !== 1 || only === undefined) {
        return (
            <ChartCard
                className={cn('rounded-lg shadow-sm', className)}
                title="Jobs by status"
                subtitle="All jobs in the period"
                option={states.length ? option : null}
                empty={states.length === 0}
            />
        );
    }
    const count = jobsByStatus[only] ?? 0;
    return (
        <Card className={cn('flex flex-col shadow-sm', className)}>
            <CardHeader>
                <CardTitle className="text-base font-semibold">Jobs by status</CardTitle>
                <CardDescription>All jobs in the period</CardDescription>
            </CardHeader>
            <CardContent className="flex flex-1 flex-col justify-center pb-10">
                <p className="font-display text-4xl font-semibold text-foreground tabular-nums">{count}</p>
                <p className="mt-1 text-sm text-muted-foreground">{onlyState(only, count)}</p>
            </CardContent>
        </Card>
    );
}
