import type { ReactElement } from 'react';
import { IconAlertTriangle, IconBriefcase2, IconMessages, IconTarget } from '@/components/icons';
import { NumberTicker } from '@/components/shared/motion/NumberTicker';
import { KpiCard, type AppointmentLite } from '@/components/dashboard';
import { KpiStrip } from '@/components/dashboard/KpiCard';
import { formatAppointmentTime } from '@/lib/formatters';
import type { CrmData, StatsData } from './homeData';

function nextLine(nextJob: AppointmentLite | undefined): string {
    if (!nextJob?.scheduled_at) return 'On your calendar';
    return `Next: ${formatAppointmentTime(nextJob.scheduled_at, { weekday: 'short', hour: 'numeric', minute: '2-digit' })}`;
}

export function KpiRow({
    stats,
    crm,
    nextJob,
    pastDueCount,
}: {
    stats: StatsData;
    crm: CrmData;
    nextJob: AppointmentLite | undefined;
    pastDueCount: number;
}): ReactElement {
    return (
        <KpiStrip>
            <KpiCard
                cell
                label="Jobs ahead"
                value={<NumberTicker value={stats.activeProjects ?? 0} />}
                tone="accent"
                icon={<IconBriefcase2 size={11} stroke={2} />}
                empty={(stats.activeProjects ?? 0) === 0}
                emptyText="Nothing booked ahead"
                detail={nextLine(nextJob)}
                href="/portal/contractor/projects"
            />
            <KpiCard
                cell
                label="To close"
                value={<NumberTicker value={pastDueCount} />}
                tone={pastDueCount > 0 ? 'warning' : 'success'}
                icon={<IconAlertTriangle size={11} stroke={2} />}
                empty={pastDueCount === 0}
                emptyText="No past jobs left to close"
                detail="Say how each one went"
                href="/portal/contractor/projects?status=past_due"
            />
            <KpiCard
                cell
                label="New leads"
                value={<NumberTicker value={crm.new_leads ?? 0} />}
                tone="info"
                icon={<IconTarget size={11} stroke={2} />}
                empty={(crm.new_leads ?? 0) === 0}
                emptyText="No new leads"
                detail="Waiting for your answer"
                href="/portal/contractor/leads"
            />
            <KpiCard
                cell
                label="Messages to answer"
                value={<NumberTicker value={crm.waiting_threads ?? 0} />}
                tone="info"
                icon={<IconMessages size={11} stroke={2} />}
                empty={(crm.waiting_threads ?? 0) === 0}
                emptyText="You’re caught up"
                detail="Customers waiting for your reply"
                href="/portal/contractor/messages"
            />
        </KpiStrip>
    );
}
