import type { ReactElement } from 'react';
import * as React from 'react';
import { Head } from '@inertiajs/react';
import { LayoutGrid, List, DollarSign, TrendingUp, Target, BarChart3 } from 'lucide-react';
import { Shell } from '@/admin/layouts/shell';
import { Button } from '@/admin/ui/button';
import { StatCard } from '@/admin/patterns/stat-card';
import { DataTable } from '@/admin/patterns/data-table';
import { formatMoney } from '@/admin/lib/formatters';
import { dealColumns } from '@/admin/features/pipeline/columns';
import { PipelineFilters } from '@/admin/features/pipeline/Filters';
import { KanbanBoard } from '@/admin/features/pipeline/Kanban';
import type { CompanyOption, DealEntry, Filters, OwnerOption, Stats } from '@/admin/features/pipeline/pipeline';

interface Props {
    deals: {
        data: DealEntry[];
        meta: { current_page: number; last_page: number; per_page: number; total: number };
    };
    stats: Stats;
    stage_counts: Record<string, number>;
    companies: CompanyOption[];
    owners: OwnerOption[];
    filters: Filters;
}

function winTone(rate: number): 'success' | 'warning' | 'destructive' {
    if (rate >= 50) return 'success';
    return rate >= 25 ? 'warning' : 'destructive';
}

function PipelineStats({ stats }: { stats: Stats }): ReactElement {
    return (
        <div className="grid grid-cols-2 gap-4 md:grid-cols-4">
            <StatCard label="Deals" value={stats.total_deals} icon={BarChart3} tone="primary" />
            <StatCard
                label="Total value"
                value={formatMoney(stats.total_value_cents)}
                icon={DollarSign}
                tone="success"
            />
            <StatCard
                label="Average deal"
                value={formatMoney(stats.avg_deal_size_cents)}
                icon={TrendingUp}
                tone="info"
            />
            <StatCard
                label="Win rate"
                value={`${String(stats.conversion_rate)}%`}
                icon={Target}
                tone={winTone(stats.conversion_rate)}
                hint={`${String(stats.won_count)} won / ${String(stats.lost_count)} lost`}
            />
        </div>
    );
}

function ViewSwitch({
    view,
    onView,
}: {
    view: 'kanban' | 'table';
    onView: (v: 'kanban' | 'table') => void;
}): ReactElement {
    return (
        <div className="flex items-center gap-2">
            <Button
                variant={view === 'kanban' ? 'secondary' : 'ghost'}
                size="icon-sm"
                onClick={() => {
                    onView('kanban');
                }}
                aria-label="Kanban view"
            >
                <LayoutGrid className="size-4" />
            </Button>
            <Button
                variant={view === 'table' ? 'secondary' : 'ghost'}
                size="icon-sm"
                onClick={() => {
                    onView('table');
                }}
                aria-label="Table view"
            >
                <List className="size-4" />
            </Button>
        </div>
    );
}

export default function PipelineIndex({ deals, stats, stage_counts, companies, owners, filters }: Props): ReactElement {
    const [view, setView] = React.useState<'kanban' | 'table'>('kanban');
    return (
        <>
            <Head title="Pipeline" />
            <Shell
                breadcrumbs={[{ label: 'Pipeline' }]}
                title="Pipeline"
                actions={<ViewSwitch view={view} onView={setView} />}
            >
                <PipelineStats stats={stats} />
                <PipelineFilters filters={filters} companies={companies} owners={owners} />
                {view === 'kanban' ? <KanbanBoard deals={deals.data} stageCounts={stage_counts} /> : null}
                {view === 'table' ? (
                    <div className="mt-4">
                        <DataTable
                            columns={dealColumns}
                            rows={deals.data}
                            meta={deals.meta}
                            rowKey={(d) => d.id}
                            basePath="/dashboard/v2/pipeline"
                            // The filter bar above searches; a second box here sent `q`, which the server doesn't read.
                            searchable={false}
                            emptyTitle="No deals found"
                            emptyDescription="Adjust your filters or create a new deal."
                            csvFilename="pipeline-export.csv"
                        />
                    </div>
                ) : null}
            </Shell>
        </>
    );
}
