import type { ReactElement } from 'react';
import * as React from 'react';
import { Link } from '@inertiajs/react';
import { Building2, FolderOpen, Mail, Phone, User, Wrench } from 'lucide-react';
import { TextsOffBadge } from '@/admin/patterns/texts-off-badge';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/admin/ui/card';
import { Badge } from '@/admin/ui/badge';
import { Button } from '@/admin/ui/button';
import { formatPhone } from '@/admin/lib/formatters';
import { ReassignForm, type ReassignProps } from './ReassignForm';
import {
    samePhone,
    type AppointmentDetailProps,
    type Appointment,
    type NoAccount,
    type RelatedDraft,
} from './appointment';

type Company = NonNullable<Appointment['company']>;

/** Booked by text, or put on the calendar by the pro: the account on the row is not the customer's. */
function NoAccountCustomer({ c }: { c: NoAccount }): ReactElement {
    return (
        <div className="flex items-start gap-2 rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] p-2">
            <User className="mt-0.5 size-4 text-[hsl(var(--v2-fg-muted))]" />
            <div className="min-w-0">
                {/* With no name on file the label is their number: say "Customer" and give the number once, below. */}
                <p className="font-medium text-[hsl(var(--v2-fg))]">
                    {c.name && !samePhone(c.name, c.phone) ? c.name : 'Customer'}
                </p>
                {c.phone ? (
                    <p className="text-xs text-[hsl(var(--v2-fg-muted))]">
                        <Phone className="mr-1 inline size-3" /> {formatPhone(c.phone)}
                    </p>
                ) : null}
                {/* As the pro's pages say it: they texted STOP, so the team calls. */}
                {c.texts_off ? (
                    <span className="mt-1 block">
                        <TextsOffBadge />
                    </span>
                ) : null}
                {c.email ? (
                    <p className="text-xs text-[hsl(var(--v2-fg-muted))]">
                        <Mail className="mr-1 inline size-3" /> {c.email}
                    </p>
                ) : null}
                <p className="mt-1 text-xs text-[hsl(var(--v2-fg-muted))]">
                    {c.how === 'text'
                        ? 'No account: they booked by texting the pro’s line.'
                        : 'No account: the pro added this appointment in the app.'}
                </p>
            </div>
        </div>
    );
}

function AccountCustomer({ user }: { user: NonNullable<Appointment['user']> }): ReactElement {
    return (
        <Link
            href={`/dashboard/v2/users/${String(user.id)}`}
            className="flex items-start gap-2 rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] p-2 hover:bg-[hsl(var(--v2-surface-2))]"
        >
            <User className="mt-0.5 size-4 text-[hsl(var(--v2-fg-muted))]" />
            <div>
                <p className="font-medium text-[hsl(var(--v2-fg))]">
                    {user.first_name} {user.last_name}
                </p>
                <p className="text-xs text-[hsl(var(--v2-fg-muted))]">
                    <Mail className="mr-1 inline size-3" /> {user.email}
                </p>
                {user.phone ? (
                    <p className="text-xs text-[hsl(var(--v2-fg-muted))]">
                        <Phone className="mr-1 inline size-3" /> {formatPhone(user.phone)}
                    </p>
                ) : null}
            </div>
        </Link>
    );
}

function Pro({
    company,
    canReassign,
    reassign,
}: {
    company: Company & { owner_id: number };
    canReassign: boolean;
    reassign: Omit<ReassignProps, 'onClose' | 'currentId'>;
}): ReactElement {
    const [open, setOpen] = React.useState(false);
    const onToggle = (): void => {
        setOpen((o) => !o);
    };
    return (
        <div className="rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] p-2">
            <div className="flex items-start justify-between gap-2">
                <Link
                    href={`/dashboard/v2/contractors/${String(company.owner_id)}`}
                    className="flex items-start gap-2 hover:underline"
                >
                    <Building2 className="mt-0.5 size-4 text-[hsl(var(--v2-fg-muted))]" />
                    <div>
                        <p className="text-xs tracking-wide text-[hsl(var(--v2-fg-muted))] uppercase">Pro</p>
                        <p className="font-medium text-[hsl(var(--v2-fg))]">
                            {company.name}
                            {company.is_admin ? (
                                <Badge tone="info" className="ml-1 align-middle">
                                    Hometown fallback
                                </Badge>
                            ) : null}
                        </p>
                    </div>
                </Link>
                {canReassign ? (
                    <Button size="sm" variant="ghost" onClick={onToggle}>
                        Reassign
                    </Button>
                ) : null}
            </div>
            {open && canReassign ? (
                <ReassignForm
                    {...reassign}
                    currentId={company.id}
                    onClose={() => {
                        setOpen(false);
                    }}
                />
            ) : null}
        </div>
    );
}

function ListingLink({ listing }: { listing: NonNullable<Appointment['listing']> }): ReactElement {
    return (
        <Link
            href={`/dashboard/v2/listings/${String(listing.id)}`}
            className="flex items-start gap-2 rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] p-2 hover:bg-[hsl(var(--v2-surface-2))]"
        >
            <Wrench className="mt-0.5 size-4 shrink-0 text-[hsl(var(--v2-fg-muted))]" />
            <div>
                <p className="text-xs tracking-wide text-[hsl(var(--v2-fg-muted))] uppercase">Listing</p>
                <p className="font-medium text-[hsl(var(--v2-fg))]">{listing.title}</p>
            </div>
        </Link>
    );
}

function Intent({ intent }: { intent: string }): ReactElement {
    return (
        <div className="flex items-start gap-2 rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] p-2">
            <Wrench className="mt-0.5 size-4 shrink-0 text-[hsl(var(--v2-fg-muted))]" />
            <div>
                <p className="text-xs tracking-wide text-[hsl(var(--v2-fg-muted))] uppercase">Service intent</p>
                <p className="font-medium text-[hsl(var(--v2-fg))]">{intent.replace(/_/g, ' ')}</p>
            </div>
        </div>
    );
}

function Drafts({ related_drafts }: { related_drafts: RelatedDraft[] }): ReactElement {
    return (
        <>
            {related_drafts.map((d) => (
                <Link
                    key={d.id}
                    href={`/dashboard/v2/calls/${String(d.id)}`}
                    className="flex items-start gap-2 rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] p-2 hover:bg-[hsl(var(--v2-surface-2))]"
                >
                    <FolderOpen className="mt-0.5 size-4 text-[hsl(var(--v2-fg-muted))]" />
                    <div>
                        <p className="text-xs tracking-wide text-[hsl(var(--v2-fg-muted))] uppercase">
                            Call draft #{d.id}
                        </p>
                        <p className="text-[hsl(var(--v2-fg))]">
                            {d.phone_e164 ?? '—'}
                            <Badge tone="neutral" className="ml-2">
                                {d.status}
                            </Badge>
                        </p>
                    </div>
                </Link>
            ))}
        </>
    );
}

function Customer({
    appointment,
    noAccount,
}: {
    appointment: Appointment;
    noAccount: NoAccount | null;
}): ReactElement | null {
    if (noAccount) return <NoAccountCustomer c={noAccount} />;
    return appointment.user ? <AccountCustomer user={appointment.user} /> : null;
}

/** The listing behind a manual booking, or what Homie understood the job to be. */
function Service({ appointment }: { appointment: Appointment }): ReactElement | null {
    if (!appointment.created_by_ai && appointment.listing) return <ListingLink listing={appointment.listing} />;
    if (appointment.created_by_ai && appointment.service_intent) return <Intent intent={appointment.service_intent} />;
    return null;
}

export function RelatedCard({
    appointment,
    noAccount,
    canReassign,
    companies,
    drafts,
}: {
    appointment: Appointment;
    noAccount: NoAccount | null;
    canReassign: boolean;
    companies: AppointmentDetailProps['assignable_companies'];
    drafts: RelatedDraft[];
}): ReactElement {
    const company = appointment.company;
    return (
        <Card>
            <CardHeader>
                <CardTitle>Related</CardTitle>
                <CardDescription>The customer and the pro on this appointment.</CardDescription>
            </CardHeader>
            <CardContent className="space-y-3 text-sm">
                <Customer appointment={appointment} noAccount={noAccount} />
                {company?.owner_id ? (
                    <Pro
                        company={{ ...company, owner_id: company.owner_id }}
                        canReassign={canReassign}
                        reassign={{ appointmentId: appointment.id, companies, noAccount }}
                    />
                ) : null}
                <Service appointment={appointment} />
                <Drafts related_drafts={drafts} />
            </CardContent>
        </Card>
    );
}
