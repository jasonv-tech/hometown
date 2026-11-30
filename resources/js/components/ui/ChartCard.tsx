import type { ReactElement } from 'react';
import * as React from 'react';
import { Chart } from '@/lib/Chart';
import type { EChartsOption } from 'echarts';
import { cn } from '@/lib/utils';
import { Card, CardContent, CardHeader, CardTitle, CardDescription } from './card';
import EmptyState from './EmptyState';

interface ChartCardProps {
    title?: React.ReactNode | undefined;
    subtitle?: React.ReactNode | undefined;
    option: EChartsOption | null;
    height?: number | undefined;
    loading?: boolean | undefined;
    empty?: boolean | undefined;
    /** What is missing, when it is not the data itself (a price, say). */
    emptyTitle?: string | undefined;
    /** The empty state's icon, when the default inbox says nothing about it. */
    emptyIcon?: React.ReactNode | undefined;
    emptyMessage?: string | undefined;
    actions?: React.ReactNode | undefined;
    className?: string | undefined;
}

function ChartHeader({
    title,
    subtitle,
    actions,
}: Pick<ChartCardProps, 'title' | 'subtitle' | 'actions'>): ReactElement {
    return (
        <CardHeader className="flex flex-row items-start justify-between gap-4 space-y-0">
            <div className="min-w-0">
                {title ? <CardTitle className="text-base font-semibold">{title}</CardTitle> : null}
                {subtitle ? <CardDescription className="mt-1">{subtitle}</CardDescription> : null}
            </div>
            {actions ? <div className="shrink-0">{actions}</div> : null}
        </CardHeader>
    );
}

function ChartBody({
    option,
    height,
    loading,
    empty,
    emptyTitle,
    emptyIcon,
    emptyMessage,
}: {
    option: EChartsOption | null;
    height: number;
    loading: boolean;
    empty: boolean;
    emptyTitle: string;
    emptyIcon: React.ReactNode;
    emptyMessage: string;
}): ReactElement {
    if (loading) return <div style={{ height }} className="w-full animate-pulse rounded-xl bg-muted" />;
    if (empty || !option) {
        return (
            <div className="flex items-center justify-center" style={{ height }}>
                <EmptyState className="w-full" icon={emptyIcon} title={emptyTitle} description={emptyMessage} />
            </div>
        );
    }
    return <Chart option={option} style={{ height, width: '100%' }} notMerge lazyUpdate opts={{ renderer: 'svg' }} />;
}

export function ChartCard({
    title,
    subtitle,
    option,
    height = 280,
    loading = false,
    empty = false,
    emptyTitle = 'Not enough data yet',
    emptyIcon,
    emptyMessage = 'No data for this period yet.',
    actions,
    className,
}: ChartCardProps): ReactElement {
    return (
        <Card className={cn('flex flex-col', className)}>
            {title || actions ? <ChartHeader title={title} subtitle={subtitle} actions={actions} /> : null}
            <CardContent>
                <ChartBody
                    option={option}
                    height={height}
                    loading={loading}
                    empty={empty}
                    emptyTitle={emptyTitle}
                    emptyIcon={emptyIcon}
                    emptyMessage={emptyMessage}
                />
            </CardContent>
        </Card>
    );
}
