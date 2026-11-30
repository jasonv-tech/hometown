import type { ReactElement, ReactNode } from 'react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { StatusBadge } from '@/components/ui/StatusBadge';
import { formatJobPrice } from '@/lib/formatters';
import { isOnlyANumber } from '@/lib/phone';
import { cn } from '@/lib/utils';
import { StreetAddressForm } from '@/web/components/shared/StreetAddressForm';
import { at, CLOSED, whereOf, type Message, type Project } from './types';

function Fact({
    label,
    value,
    className,
}: {
    label: string;
    value: ReactNode;
    className?: string;
}): ReactElement {
    return (
        <div className={cn('rounded-lg bg-muted/40 px-3 py-2.5', className)}>
            <dt className="text-xs font-medium text-muted-foreground">{label}</dt>
            <dd className="mt-0.5 text-sm font-medium text-foreground tabular-nums">{value}</dd>
        </div>
    );
}

export function ContactLine({ icon, children }: { icon: ReactNode; children: ReactNode }): ReactElement {
    return (
        <div className="flex min-w-0 items-center gap-3 text-sm">
            <span className="shrink-0 text-muted-foreground">{icon}</span>
            <div className="min-w-0 truncate">{children}</div>
        </div>
    );
}

/** A customer known only by the number: the number is already the line under Customer. */
function whoToAsk(customer: Project['customer']): string {
    return customer?.name && !isOnlyANumber(customer.name) ? customer.name : 'the customer';
}

/** The address, or the area and a form for the street while the job is still ahead. */
function WhereFact({
    project,
    onChange,
}: {
    project: Project;
    onChange: (project: Project) => void;
}): ReactElement | null {
    const where = whereOf(project);
    const askForStreet = !!project.needs_street && !CLOSED.includes(project.status);
    if (!where && !askForStreet) return null;
    const who = whoToAsk(project.customer);
    return (
        <Fact
            label={project.needs_street && project.area ? 'Area' : 'Address'}
            value={
                askForStreet ? (
                    <>
                        {`${where ? `${where}. ` : ''}No street address yet: ask ${who} for it, or add it here.`}
                        <StreetAddressForm<{ appointment: Project }>
                            endpoint={`/portal/contractor/projects/${String(project.id)}/address`}
                            onSaved={(data) => {
                                onChange({ ...project, ...data.appointment });
                            }}
                        />
                    </>
                ) : (
                    where
                )
            }
            className="sm:col-span-2"
        />
    );
}

export function JobCard({
    project,
    onChange,
}: {
    project: Project;
    onChange: (project: Project) => void;
}): ReactElement {
    const price = formatJobPrice(project.price, project.price_min, project.price_max);
    const quotedRange = project.price_min != null && project.price_max != null && project.price_max > project.price_min;
    return (
        <Card>
            <CardHeader className="flex flex-row items-center justify-between gap-3 space-y-0">
                <CardTitle className="text-base font-semibold">The job</CardTitle>
                {project.past_due ? (
                    <StatusBadge status="past_due" label="To close" />
                ) : (
                    <StatusBadge status={project.status} label={project.did_not_happen ? 'Didn’t happen' : undefined} />
                )}
            </CardHeader>
            <CardContent className="space-y-4">
                <dl className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <Fact label="When" value={at(project.scheduled_at)} />
                    <Fact label={quotedRange ? 'Estimate' : 'Price'} value={price ?? 'Not set'} />
                    <WhereFact project={project} onChange={onChange} />
                </dl>
                {project.details ? (
                    <div>
                        <p className="mb-1 text-xs font-medium text-muted-foreground">Notes</p>
                        <p className="rounded-lg bg-muted/50 p-3 text-sm whitespace-pre-line text-foreground">
                            {project.details}
                        </p>
                    </div>
                ) : null}
            </CardContent>
        </Card>
    );
}

export function HistoryCard({ histories }: { histories: Project['histories'] }): ReactElement {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-base font-semibold">What happened</CardTitle>
            </CardHeader>
            <CardContent>
                <ol className="relative space-y-4 border-l border-border pl-5">
                    {histories.map((h) => (
                        <li key={h.id} className="relative">
                            <span
                                className="absolute top-1.5 -left-[25px] h-2.5 w-2.5 rounded-full bg-portal-accent"
                                aria-hidden
                            />
                            <div className="flex flex-wrap items-center gap-2">
                                <StatusBadge status={h.status} size="sm" />
                                {h.created_at ? (
                                    <span className="text-xs text-muted-foreground tabular-nums">
                                        {at(h.created_at)}
                                    </span>
                                ) : null}
                            </div>
                            {h.note ? <p className="mt-1 text-sm text-foreground">{h.note}</p> : null}
                        </li>
                    ))}
                </ol>
            </CardContent>
        </Card>
    );
}

export function ConversationCard({
    project,
    messages,
    customerName,
}: {
    project: Project;
    messages: Message[];
    customerName: string;
}): ReactElement {
    const conversationHref = `/portal/contractor/messages?appointment=${String(project.id)}`;
    return (
        <Card>
            <CardHeader className="flex flex-row items-center justify-between gap-3 space-y-0">
                <CardTitle className="text-base font-semibold">Conversation</CardTitle>
                {project.thread_id ? (
                    <Button variant="outline" size="sm" asChild>
                        <a href={conversationHref}>Open</a>
                    </Button>
                ) : null}
            </CardHeader>
            <CardContent>
                {messages.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        {project.thread_id ? 'No messages yet.' : 'This job has no conversation in the portal.'}
                    </p>
                ) : (
                    <ul className="space-y-2">
                        {messages.map((m) => (
                            <li
                                key={m.id}
                                className={cn(
                                    'max-w-[85%] rounded-xl px-3 py-2 text-sm whitespace-pre-line',
                                    m.mine ? 'ml-auto bg-primary text-primary-foreground' : 'bg-muted text-foreground',
                                )}
                            >
                                <span className="sr-only">{m.mine ? 'You: ' : `${customerName}: `}</span>
                                {m.text}
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}
