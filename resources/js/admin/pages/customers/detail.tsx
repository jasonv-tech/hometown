import type { ReactElement } from 'react';
import * as React from 'react';
import { Head, Link } from '@inertiajs/react';
import { Calendar, DollarSign, FileText, Heart, PhoneCall } from 'lucide-react';
import { Shell } from '@/admin/layouts/shell';
import { Badge } from '@/admin/ui/badge';
import { Button } from '@/admin/ui/button';
import { StatCard } from '@/admin/patterns/stat-card';
import { formatMoney } from '@/admin/lib/formatters';
import { cn } from '@/admin/lib/cn';
import { useTabScroller } from '@/lib/tabScroller';
import { ActivityCard } from '@/admin/features/customer-detail/ActivityCard';
import { ProfileCard } from '@/admin/features/customer-detail/ProfileCard';
import { AppointmentsTab, DealsTab, OverviewTab } from '@/admin/features/customer-detail/TabPanels';
import { NotesTab, TasksTab } from '@/admin/features/customer-detail/TaskNoteTabs';
import {
    TABS,
    type AggregateStats,
    type CustomerDetailProps,
    type TabId,
} from '@/admin/features/customer-detail/types';

function workDone(aggregate: AggregateStats): string {
    return aggregate.work_done_cents === 0 && (aggregate.unpriced_jobs ?? 0) > 0
        ? 'No price yet'
        : formatMoney(aggregate.work_done_cents);
}

function unpricedHint(aggregate: AggregateStats): string | undefined {
    const unpriced = aggregate.unpriced_jobs ?? 0;
    if (aggregate.work_done_cents === 0 || unpriced === 0) return undefined;
    return `${String(unpriced)} ${unpriced === 1 ? 'job' : 'jobs'} with no price yet`;
}

/** Four across only when the column has room for "Not scored yet" (56rem), by its own width, not the screen's. */
function CustomerStats({ aggregate }: { aggregate: AggregateStats }): ReactElement {
    return (
        <div className="@container">
            <div className="grid grid-cols-2 gap-3 @4xl:grid-cols-4">
                <StatCard
                    label="Work done"
                    value={workDone(aggregate)}
                    hint={unpricedHint(aggregate)}
                    icon={DollarSign}
                    tone="success"
                />
                <StatCard label="Deals" value={aggregate.total_deals} icon={FileText} tone="primary" />
                <StatCard label="Appointments" value={aggregate.total_appointments} icon={Calendar} tone="info" />
                <StatCard
                    label="Health score"
                    value={aggregate.avg_health_score ?? 'Not scored yet'}
                    icon={Heart}
                    tone={(aggregate.avg_health_score ?? 0) >= 70 ? 'success' : 'warning'}
                />
            </div>
        </div>
    );
}

/** Scrolls sideways on a phone, fades where there is more, keeps the chosen one in view. */
function TabBar({ activeTab, onChange }: { activeTab: TabId; onChange: (tab: TabId) => void }): ReactElement {
    const [tabBarRef, tabsOverflow] = useTabScroller<HTMLDivElement>('[aria-current="true"]');
    return (
        <div
            ref={tabBarRef}
            data-overflow={tabsOverflow || undefined}
            className="flex items-center gap-1 overflow-x-auto border-b border-[hsl(var(--v2-border))] [scrollbar-width:none] data-[overflow]:[mask-image:linear-gradient(to_right,black_85%,transparent)] [&::-webkit-scrollbar]:hidden"
        >
            {TABS.map((tab) => (
                <button
                    key={tab.id}
                    type="button"
                    onClick={() => {
                        onChange(tab.id);
                    }}
                    aria-current={activeTab === tab.id ? 'true' : undefined}
                    className={cn(
                        'flex shrink-0 items-center gap-1.5 border-b-2 px-3 py-2.5 text-xs font-medium whitespace-nowrap transition-colors',
                        activeTab === tab.id
                            ? 'border-[hsl(var(--v2-primary))] text-[hsl(var(--v2-fg))]'
                            : 'border-transparent text-[hsl(var(--v2-fg-muted))] hover:text-[hsl(var(--v2-fg))]',
                    )}
                >
                    <tab.icon className="size-3.5" />
                    {tab.label}
                </button>
            ))}
        </div>
    );
}

function ActivePanel({
    tab,
    props,
}: {
    tab: TabId;
    props: Pick<CustomerDetailProps, 'appointments' | 'deals' | 'tasks' | 'notes' | 'user'>;
}): ReactElement {
    switch (tab) {
        case 'overview':
            return <OverviewTab appointments={props.appointments} deals={props.deals.data} />;
        case 'appointments':
            return <AppointmentsTab appointments={props.appointments} firstName={props.user.first_name} />;
        case 'quotes':
            return <DealsTab deals={props.deals.data} />;
        case 'messages':
            return <TasksTab tasks={props.tasks.data} />;
        case 'notes':
            return <NotesTab notes={props.notes} />;
    }
}

export default function CustomerDetail(props: CustomerDetailProps): ReactElement {
    const { user, aggregate, companies, tags, timeline } = props;
    const [activeTab, setActiveTab] = React.useState<TabId>('overview');
    const fullName = `${user.first_name} ${user.last_name}`.trim() || 'Customer';

    return (
        <>
            <Head title={`${fullName} · Customer`} />
            <Shell
                breadcrumbs={[{ label: 'Users', href: '/dashboard/v2/users' }, { label: fullName }]}
                title={fullName}
                // Only actions that do something.
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <Badge tone={user.is_active ? 'success' : 'destructive'}>
                            {user.is_active ? 'Active' : 'Suspended'}
                        </Badge>
                        <Button asChild>
                            <Link href={`/dashboard/v2/calls/new?user_id=${String(user.id)}`}>
                                <PhoneCall className="size-3.5" /> Book a job
                            </Link>
                        </Button>
                    </div>
                }
            >
                <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                    <div className="space-y-4 lg:col-span-3">
                        <ProfileCard
                            user={user}
                            fullName={fullName}
                            aggregate={aggregate}
                            tags={tags}
                            companies={companies}
                        />
                    </div>
                    <div className="space-y-4 lg:col-span-6">
                        <CustomerStats aggregate={aggregate} />
                        <TabBar activeTab={activeTab} onChange={setActiveTab} />
                        <ActivePanel tab={activeTab} props={props} />
                    </div>
                    <div className="space-y-4 lg:col-span-3">
                        <ActivityCard timeline={timeline.data} />
                    </div>
                </div>
            </Shell>
        </>
    );
}
