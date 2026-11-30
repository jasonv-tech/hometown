import type { ReactElement, ReactNode } from 'react';
import { Card, CardContent } from '@/components/ui/card';
import { StatusBadge, lifecycleBadgeKey } from '@/components/ui/StatusBadge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    IconCalendarEvent,
    IconCheck,
    IconFileText,
    IconMail,
    IconMessageCircle2,
    IconMinus,
    IconPhone,
    IconUser,
} from '@/components/icons';
import { formatDate, formatPhone } from '@/lib/formatters';
import type { CrmCustomer } from '@/types/crm';

function initials(customer: CrmCustomer): string | null {
    const letters = `${customer.first_name.trim()[0] ?? ''}${customer.last_name?.trim()[0] ?? ''}`;
    return /^[a-z]+$/i.test(letters) ? letters.toUpperCase() : null;
}

/** Whether the customer agreed to texts or emails, readable at a glance. */
function OptIn({ on }: { on: boolean }): ReactElement {
    return (
        <span className="inline-flex items-center gap-1.5">
            {on ? (
                <IconCheck size={14} className="text-success-ink" aria-hidden="true" />
            ) : (
                <IconMinus size={14} className="text-muted-foreground" aria-hidden="true" />
            )}
            {on ? 'Opted in' : 'Not opted in'}
        </span>
    );
}

function DetailRow({ label, children }: { label: string; children: ReactNode }): ReactElement {
    return (
        <div className="flex items-baseline justify-between gap-4 py-2">
            <dt className="text-sm text-muted-foreground">{label}</dt>
            <dd className="text-right text-sm font-medium text-foreground">{children}</dd>
        </div>
    );
}

function ContactLinks({ customer, phone }: { customer: CrmCustomer; phone: string }): ReactElement {
    return (
        <ul className="space-y-1">
            {customer.email ? (
                <li>
                    <a
                        href={`mailto:${customer.email}`}
                        className="-mx-2 flex min-h-10 items-center gap-2.5 rounded-lg px-2 text-sm text-foreground transition-colors hover:bg-muted"
                    >
                        <IconMail size={16} className="shrink-0 text-muted-foreground" aria-hidden="true" />
                        <span className="truncate">{customer.email}</span>
                    </a>
                </li>
            ) : null}
            {phone ? (
                <li>
                    <a
                        href={`tel:${String(customer.phone_e164)}`}
                        className="-mx-2 flex min-h-10 items-center gap-2.5 rounded-lg px-2 text-sm text-foreground tabular-nums transition-colors hover:bg-muted"
                    >
                        <IconPhone size={16} className="shrink-0 text-muted-foreground" aria-hidden="true" />
                        {phone}
                    </a>
                </li>
            ) : null}
        </ul>
    );
}

/** By id only: a name, an email or a phone in a link ends up in every log that keeps it. */
function Actions({ customer }: { customer: CrmCustomer }): ReactElement {
    const quoteHref = `/portal/contractor/quotes?new=1&customer_id=${String(customer.id)}`;
    const scheduleHref = `/portal/contractor/quick-schedule?customer_id=${String(customer.id)}`;
    return (
        <div className="grid grid-cols-2 gap-2">
            <Button variant="outline" className="h-10" asChild>
                <a href={quoteHref}>
                    <IconFileText size={16} aria-hidden="true" />
                    Quote
                </a>
            </Button>
            <Button variant="outline" className="h-10" asChild>
                <a href={scheduleHref}>
                    <IconCalendarEvent size={16} aria-hidden="true" />
                    Schedule
                </a>
            </Button>
            {customer.email ? (
                <Button variant="outline" className="col-span-2 h-10" asChild>
                    <a href={`/portal/contractor/messages?customer_id=${String(customer.id)}`}>
                        <IconMessageCircle2 size={16} aria-hidden="true" />
                        Message
                    </a>
                </Button>
            ) : null}
        </div>
    );
}

function Details({ customer }: { customer: CrmCustomer }): ReactElement {
    return (
        <dl className="divide-y divide-border border-t border-border">
            <DetailRow label="Customer since">{formatDate(customer.created_at)}</DetailRow>
            {customer.last_job_at ? <DetailRow label="Last job">{formatDate(customer.last_job_at)}</DetailRow> : null}
            <DetailRow label="Texts">
                <OptIn on={customer.sms_opt_in} />
            </DetailRow>
            <DetailRow label="Emails">
                <OptIn on={customer.email_opt_in} />
            </DetailRow>
            {customer.health_score != null ? (
                <DetailRow label="Health score">{customer.health_score} of 100</DetailRow>
            ) : null}
            {customer.churn_risk != null ? (
                <DetailRow label="Risk of losing them">{customer.churn_risk}%</DetailRow>
            ) : null}
        </dl>
    );
}

function Tags({ tags }: { tags: string[] }): ReactElement {
    return (
        <div className="flex flex-wrap gap-1.5">
            {tags.map((tag) => (
                <Badge key={tag} variant="secondary">
                    {tag}
                </Badge>
            ))}
        </div>
    );
}

export function CustomerSummary({ customer, name }: { customer: CrmCustomer; name: string }): ReactElement {
    const tags = (customer.tags_text ?? '')
        .split(',')
        .map((t) => t.trim())
        .filter(Boolean);
    const letters = initials(customer);
    const phone = formatPhone(customer.phone_e164);
    return (
        <Card className="shadow-sm">
            <CardContent className="space-y-5 pt-6">
                <div className="flex items-center gap-3">
                    <div className="flex size-12 shrink-0 items-center justify-center rounded-full bg-muted text-base font-semibold text-foreground">
                        {letters ?? <IconUser size={22} aria-hidden="true" />}
                    </div>
                    <div className="min-w-0">
                        <p className="truncate font-semibold text-foreground">{name}</p>
                        <StatusBadge
                            status={lifecycleBadgeKey(customer.lifecycle_stage)}
                            label={customer.lifecycle_stage_label}
                            size="sm"
                            className="mt-1"
                        />
                    </div>
                </div>
                {customer.email || phone ? <ContactLinks customer={customer} phone={phone} /> : null}
                <Actions customer={customer} />
                <Details customer={customer} />
                {tags.length > 0 ? <Tags tags={tags} /> : null}
            </CardContent>
        </Card>
    );
}
