import type { ReactElement } from 'react';
import { useState } from 'react';
import { Mail, MapPin, Phone, User as UserIcon } from 'lucide-react';
import { toast } from 'sonner';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { StatusBadge } from '@/components/ui/StatusBadge';
import { csrfToken } from '@/lib/csrf';
import { formatAppointmentTime, formatDollars, formatPhone } from '@/lib/formatters';
import { readJsonOrNull } from '@/lib/json';
import { isOnlyANumber } from '@/lib/phone';
import { JobActions } from '@/web/components/shared/JobActions';
import { TextsOffNote } from '@/web/components/shared/TextsOff';
import { ContactLine } from './JobCards';
import { whereOf, type Invoice, type Project } from './types';

/** Known only by the number the job came from: the number shows once, as the line to call. */
function onlyTheNumber(customer: Project['customer']): boolean {
    return !!(customer?.name && customer.phone && isOnlyANumber(customer.name));
}

/** The ways to reach the customer they gave. */
function Reach({ customer }: { customer: NonNullable<Project['customer']> }): ReactElement {
    return (
        <>
            {customer.texts_off ? <TextsOffNote name={customer.name} /> : null}
            {customer.phone ? (
                <ContactLine icon={<Phone className="h-4 w-4" aria-hidden />}>
                    <a href={`tel:${customer.phone}`} className="text-foreground tabular-nums hover:underline">
                        {formatPhone(customer.phone)}
                    </a>
                </ContactLine>
            ) : null}
            {customer.email ? (
                <ContactLine icon={<Mail className="h-4 w-4" aria-hidden />}>
                    <a href={`mailto:${customer.email}`} className="block truncate text-foreground hover:underline">
                        {customer.email}
                    </a>
                </ContactLine>
            ) : null}
        </>
    );
}

export function CustomerCard({ project, customerName }: { project: Project; customerName: string }): ReactElement {
    const where = whereOf(project);
    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-base font-semibold">Customer</CardTitle>
            </CardHeader>
            <CardContent className="space-y-3">
                {onlyTheNumber(project.customer) ? null : (
                    <ContactLine icon={<UserIcon className="h-4 w-4" aria-hidden />}>
                        <span className="font-medium text-foreground">{customerName}</span>
                    </ContactLine>
                )}
                {project.customer ? <Reach customer={project.customer} /> : null}
                {where ? (
                    <ContactLine icon={<MapPin className="h-4 w-4" aria-hidden />}>
                        <span className="text-foreground">{where}</span>
                    </ContactLine>
                ) : null}
            </CardContent>
        </Card>
    );
}

async function acceptJob(id: number): Promise<boolean> {
    const res = await fetch(`/portal/contractor/projects/${String(id)}/accept`, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' },
        credentials: 'same-origin',
    });
    const data = await readJsonOrNull<{ success?: boolean }>(res);
    return res.ok && data?.success === true;
}

export function AcceptCard({ project, onAccepted }: { project: Project; onAccepted: () => void }): ReactElement {
    const [accepting, setAccepting] = useState(false);
    const accept = async (): Promise<void> => {
        setAccepting(true);
        try {
            if (!(await acceptJob(project.id))) {
                toast.error('We couldn’t accept this job. Try again.');
                return;
            }
            onAccepted();
            toast.success(
                project.customer?.reachable === false
                    ? 'Job accepted'
                    : `Job accepted. ${project.customer?.name || 'The customer'} is told.`,
            );
        } catch {
            toast.error('We couldn’t reach the server. Check your connection and try again.');
        } finally {
            setAccepting(false);
        }
    };
    return (
        <Card className="border-border">
            <CardHeader>
                <CardTitle className="text-base font-semibold">Waiting for you to accept</CardTitle>
                <CardDescription>
                    Accept to take the job, or pass it to a pro you trust before it starts.
                </CardDescription>
            </CardHeader>
            <CardContent className="space-y-2">
                <Button className="h-10 w-full" loading={accepting} onClick={() => void accept()}>
                    Accept job
                </Button>
                <Button variant="outline" className="h-10 w-full" asChild>
                    <a href={`/portal/contractor/referrals?appointment=${String(project.id)}`}>Pass it on</a>
                </Button>
            </CardContent>
        </Card>
    );
}

function nextStepTitle(project: Project, needsPrice: boolean): string {
    if (needsPrice) return 'What you charged';
    return project.past_due || project.can_still_close ? 'Close this job' : 'Next step';
}

export function NextStepCard({
    project,
    needsPrice,
    onChange,
}: {
    project: Project;
    needsPrice: boolean;
    onChange: (project: Project) => void;
}): ReactElement {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-base font-semibold">{nextStepTitle(project, needsPrice)}</CardTitle>
                {project.past_due ? (
                    <CardDescription>
                        {/* Only a customer with an account can rate: one who booked by text is not promised it. */}
                        {project.customer?.has_account
                            ? 'Its time has passed. Say how it went so the customer can rate the work.'
                            : 'Its time has passed. Say how it went.'}
                    </CardDescription>
                ) : null}
                {project.can_still_close ? (
                    <CardDescription>
                        We cancelled it because it was left open. If you did the work, mark it done within 30 days.
                    </CardDescription>
                ) : null}
                {needsPrice ? (
                    <CardDescription>This job has no price yet, so Work done doesn’t count it.</CardDescription>
                ) : null}
            </CardHeader>
            <CardContent>
                <JobActions job={project} onChange={onChange} />
            </CardContent>
        </Card>
    );
}

export function InvoicesCard({ project, invoices }: { project: Project; invoices: Invoice[] }): ReactElement {
    const invoiceHref = `/portal/contractor/invoices?new=1&appointment=${String(project.id)}${project.invoice_client_id ? `&client_id=${String(project.invoice_client_id)}` : ''}`;
    return (
        <Card>
            <CardHeader className="flex flex-row items-center justify-between gap-3 space-y-0">
                <CardTitle className="text-base font-semibold">Invoices</CardTitle>
                <Button size="sm" variant="outline" asChild>
                    <a href={invoiceHref}>New invoice</a>
                </Button>
            </CardHeader>
            <CardContent>
                {invoices.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        None yet. You can bill a job more than once: a deposit, the labor, the materials.
                    </p>
                ) : (
                    <ul className="space-y-2">
                        {invoices.map((inv) => (
                            <li key={inv.id}>
                                <a
                                    href={`/portal/contractor/invoices/${String(inv.id)}`}
                                    className="flex items-center justify-between gap-3 rounded-lg border border-border px-4 py-3 transition-colors hover:bg-muted/50"
                                >
                                    <div className="min-w-0">
                                        <p className="truncate text-sm font-medium text-foreground">{inv.number}</p>
                                        <div className="mt-1 flex items-center gap-2">
                                            <StatusBadge status={inv.status} size="sm" />
                                            {inv.issued_at ? (
                                                <span className="text-xs text-muted-foreground tabular-nums">
                                                    {formatAppointmentTime(inv.issued_at, {
                                                        month: 'short',
                                                        day: 'numeric',
                                                        year: 'numeric',
                                                    })}
                                                </span>
                                            ) : null}
                                        </div>
                                    </div>
                                    <span className="shrink-0 text-sm font-semibold text-foreground tabular-nums">
                                        {formatDollars(inv.total)}
                                    </span>
                                </a>
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}

export function RatingCard({ rating, review }: { rating: number; review: string | null }): ReactElement {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-base font-semibold">Customer rating</CardTitle>
            </CardHeader>
            <CardContent>
                <p className="text-2xl font-semibold text-foreground tabular-nums">{rating} of 5</p>
                {review ? <p className="mt-2 text-sm text-muted-foreground">{review}</p> : null}
            </CardContent>
        </Card>
    );
}
