import type { ReactElement } from 'react';
import { useState } from 'react';
import { ArrowLeft } from 'lucide-react';
import { PageShell } from '@/components/layouts/PageShell';
import { Button } from '@/components/ui/button';
import EmptyState from '@/components/ui/EmptyState';
import { usePageProps } from '@/hooks/usePageProps';
import type { PortalPageProps } from '@/types/user';
import { ConversationCard, HistoryCard, JobCard } from '@/web/components/project-detail/JobCards';
import {
    AcceptCard,
    CustomerCard,
    InvoicesCard,
    NextStepCard,
    RatingCard,
} from '@/web/components/project-detail/SideCards';
import {
    at,
    CLOSED,
    NO_INVOICES,
    NO_MESSAGES,
    type Invoice,
    type Message,
    type Project,
} from '@/web/components/project-detail/types';

function NotFound({ user, profileContext }: PortalPageProps): ReactElement {
    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="contractor-project-detail"
            title="Job"
            breadcrumbs={[{ label: 'Jobs', href: '/portal/contractor/projects' }, { label: 'Not found' }]}
        >
            <EmptyState
                title="We couldn’t find this job"
                description="It may have been removed, or it belongs to another business."
                action={
                    <Button variant="outline" asChild>
                        <a href="/portal/contractor/projects">All jobs</a>
                    </Button>
                }
            />
        </PageShell>
    );
}

function SideColumn({
    project,
    invoices,
    customerName,
    onChange,
}: {
    project: Project;
    invoices: Invoice[];
    customerName: string;
    onChange: (project: Project) => void;
}): ReactElement {
    const closed = CLOSED.includes(project.status);
    // Finished with only an estimate: the work done counts it once the pro says what they charged.
    const needsPrice = project.status === 'completed' && !(project.price != null && project.price > 0);
    return (
        <div className="space-y-4">
            <CustomerCard project={project} customerName={customerName} />
            {project.awaiting_acceptance && !project.past_due ? (
                <AcceptCard
                    project={project}
                    onAccepted={() => {
                        onChange({ ...project, awaiting_acceptance: false });
                    }}
                />
            ) : null}
            {!closed || project.can_still_close || needsPrice ? (
                <NextStepCard project={project} needsPrice={needsPrice} onChange={onChange} />
            ) : null}
            <InvoicesCard project={project} invoices={invoices} />
            {project.rating != null ? <RatingCard rating={project.rating} review={project.review} /> : null}
        </div>
    );
}

function ProjectBody({ initial }: { initial: Project }): ReactElement {
    const [project, setProject] = useState(initial);
    const messages = usePageProps<Message[]>('messages', NO_MESSAGES);
    const invoices = usePageProps<Invoice[]>('invoices', NO_INVOICES);
    const customerName = project.customer?.name || 'No customer on file';
    return (
        <div className="grid grid-cols-1 gap-4 lg:grid-cols-[minmax(0,1fr)_320px]">
            <div className="space-y-4">
                <JobCard project={project} onChange={setProject} />
                {project.histories.length > 0 ? <HistoryCard histories={project.histories} /> : null}
                <ConversationCard project={project} messages={messages} customerName={customerName} />
            </div>
            <SideColumn project={project} invoices={invoices} customerName={customerName} onChange={setProject} />
        </div>
    );
}

export default function ContractorProjectDetailV2({ user, profileContext }: PortalPageProps): ReactElement {
    const project = usePageProps<Project | null>('project', null);
    if (!project) return <NotFound user={user} profileContext={profileContext} />;
    const title = project.title ?? 'Job';
    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="contractor-project-detail"
            title={title}
            subtitle={at(project.scheduled_at)}
            breadcrumbs={[{ label: 'Jobs', href: '/portal/contractor/projects' }, { label: title }]}
            actions={
                <Button variant="outline" asChild>
                    <a href="/portal/contractor/projects">
                        <ArrowLeft className="h-4 w-4" aria-hidden />
                        All jobs
                    </a>
                </Button>
            }
        >
            <ProjectBody initial={project} />
        </PageShell>
    );
}
