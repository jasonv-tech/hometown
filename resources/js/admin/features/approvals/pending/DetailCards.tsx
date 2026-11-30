import type { ReactElement, ReactNode } from 'react';
import { Link } from '@inertiajs/react';
import { ContactCard } from '@/admin/patterns/contact-card';
import { Card, CardHeader, CardTitle, CardContent } from '@/admin/ui/card';
import { MissingList } from '@/admin/patterns/missing-list';
import { Badge } from '@/admin/ui/badge';
import { formatPhone } from '@/admin/lib/formatters';
import { ID_LABEL, type ApprovalState } from '@/admin/patterns/approval-question';

interface Company {
    id: number;
    name: string;
    zipcode: string | null;
    service_area: string | null;
    service_radius_km: number | null;
    primary_specialty: string | null;
    business_phone: string | null;
    business_email: string | null;
    website: string | null;
    listings: { id: number; title: string }[];
}

interface Document {
    id: number;
    type: string;
    status: string;
    uploaded_at: string | null;
}

const DOCUMENT_LABEL: Record<string, string> = {
    id_front: 'ID, front',
    id_back: 'ID, back',
    business_license: 'Business license',
    insurance: 'Insurance',
    w9: 'W-9',
    other: 'Other document',
};

export interface PendingDetailProps {
    contractor: {
        id: number;
        first_name: string;
        last_name: string;
        email: string;
        phone: string | null;
        created_at: string | null;
        companies: Company[];
        documents: Document[];
        /** The rule the queue and Approve read: what the profile lacks, their ID, and the trade in their area. */
        missing: string[];
        id_status: ApprovalState['id_status'];
        id_url: string | null;
        trade_coverage: number;
        primary_specialty: string | null;
        ready: boolean;
    };
}

function Fact({ label, children }: { label: string; children: ReactNode }): ReactElement {
    return (
        <div className="flex gap-2">
            <dt className="w-32 shrink-0 text-[hsl(var(--v2-fg-muted))]">{label}</dt>
            <dd className="min-w-0 text-[hsl(var(--v2-fg))]">{children}</dd>
        </div>
    );
}

type PendingContractor = PendingDetailProps['contractor'];

function DocStatus({ status }: { status: string }): ReactElement {
    if (status === 'approved') return <Badge tone="success">Approved</Badge>;
    if (status === 'rejected') return <Badge tone="destructive">Rejected</Badge>;
    return <Badge tone="warning">To review</Badge>;
}

export function ContactWithDocuments({ contractor }: { contractor: PendingContractor }): ReactElement {
    return (
        <ContactCard email={contractor.email} phone={contractor.phone} className="lg:col-span-2">
            <div className="border-t border-[hsl(var(--v2-border))] pt-3">
                <p className="text-xs tracking-wide text-[hsl(var(--v2-fg-muted))] uppercase">Documents they sent</p>
                {contractor.documents.length === 0 ? (
                    <p className="mt-1 text-[hsl(var(--v2-fg-muted))]">
                        None yet. You can still approve them; you’ll be asked to confirm.
                    </p>
                ) : (
                    <ul className="mt-1 space-y-1">
                        {contractor.documents.map((d) => (
                            <li key={d.id} className="flex items-center justify-between gap-3">
                                <span>{DOCUMENT_LABEL[d.type] ?? d.type}</span>
                                <DocStatus status={d.status} />
                            </li>
                        ))}
                    </ul>
                )}
                {contractor.documents.length > 0 ? (
                    <Link
                        href={`/dashboard/v2/verifications/${String(contractor.id)}`}
                        className="mt-2 inline-block text-sm font-medium text-[hsl(var(--v2-fg))] hover:underline"
                    >
                        Open the documents
                    </Link>
                ) : null}
            </div>
        </ContactCard>
    );
}

/** How many verified pros of the trade already cover the area: the site promises no more than two. */
function coverageLine(count: number, trade: string): string {
    if (count === 0) return `No verified ${trade} pro yet`;
    return `${String(count)} verified ${trade} ${count === 1 ? 'pro' : 'pros'}${count >= 2 ? '. The site promises no more than 2.' : ''}`;
}

/** What approving would go by: the profile, the ID, and the trade in their area. */
export function ApprovalFacts({ contractor }: { contractor: PendingContractor }): ReactElement {
    const id = ID_LABEL[contractor.id_status];
    return (
        <dl className="space-y-2 text-sm">
            <Fact label="Profile">
                {contractor.missing.length === 0 ? (
                    <span className="text-[hsl(var(--v2-success-fg))]">Complete</span>
                ) : (
                    <span className="text-[hsl(var(--v2-warning-fg))]">
                        Missing: <MissingList items={contractor.missing} />
                    </span>
                )}
            </Fact>
            <Fact label="ID">
                {contractor.id_url ? (
                    <a
                        href={contractor.id_url}
                        target="_blank"
                        rel="noreferrer"
                        aria-label={`${id.label}: open the ID`}
                    >
                        <Badge tone={id.tone}>{id.label}</Badge>
                    </a>
                ) : (
                    <Badge tone={id.tone}>{id.label}</Badge>
                )}
            </Fact>
            {contractor.primary_specialty ? (
                <Fact label="In their area">
                    <span
                        className={
                            contractor.trade_coverage >= 2 ? 'font-medium text-[hsl(var(--v2-warning-fg))]' : undefined
                        }
                    >
                        {coverageLine(contractor.trade_coverage, contractor.primary_specialty)}
                    </span>
                </Fact>
            ) : null}
        </dl>
    );
}

/** A radius around nowhere reads as nonsense: the radius only follows a place. */
function whereOf(c: Company): string {
    const place = [...new Set([c.service_area, c.zipcode].filter(Boolean))].join(' · ');
    if (!place) return 'Not given yet';
    return c.service_radius_km ? `${place}, within ${String(Math.round(c.service_radius_km * 0.621))} miles` : place;
}

function CompanyFacts({ c }: { c: Company }): ReactElement {
    return (
        <div className="rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] p-3">
            <p className="font-medium text-[hsl(var(--v2-fg))]">{c.name}</p>
            <dl className="mt-2 grid grid-cols-1 gap-x-6 gap-y-1.5 text-sm sm:grid-cols-2">
                <Fact label="Trade">{c.primary_specialty ?? 'Not given yet'}</Fact>
                <Fact label="Where">{whereOf(c)}</Fact>
                <Fact label="Business phone">{c.business_phone ? formatPhone(c.business_phone) : 'Not given yet'}</Fact>
                <Fact label="Business email">{c.business_email ?? 'Not given yet'}</Fact>
                {c.website ? <Fact label="Website">{c.website}</Fact> : null}
                <Fact label="Services">
                    {c.listings.length > 0 ? c.listings.map((l) => l.title).join(', ') : 'None added yet'}
                </Fact>
            </dl>
        </div>
    );
}

export function BusinessCard({ companies }: { companies: Company[] }): ReactElement {
    return (
        <Card className="lg:col-span-3">
            <CardHeader>
                <CardTitle>Business</CardTitle>
            </CardHeader>
            <CardContent className="space-y-3">
                {companies.length === 0 ? (
                    <p className="text-sm text-[hsl(var(--v2-fg-muted))]">No company registered yet.</p>
                ) : (
                    companies.map((c) => <CompanyFacts key={c.id} c={c} />)
                )}
            </CardContent>
        </Card>
    );
}
