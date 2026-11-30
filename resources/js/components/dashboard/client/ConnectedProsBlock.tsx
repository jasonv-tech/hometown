import type { ReactElement } from 'react';
import { BentoTile, CompanyAvatar } from '@/components/shared/bento';
import { Button } from '@/components/ui/button';
import { IconMail, IconPhone, IconUserCheck } from '@/components/icons';
import { formatPhone } from '@/lib/formatters';

export interface ConnectedCompany {
    id: number;
    name: string;
    logo_url: string | null;
    brand_color: string | null;
    phone: string | null;
    email: string | null;
    /** What the pro invited them about ("Fence repair"), when they did. */
    service: string | null;
}

interface Props {
    companies: ConnectedCompany[];
}

/**
 * The pros whose records are tied to this account (an accepted invitation, or
 * a past appointment the CRM backfill linked), with a way to reach each one.
 * Renders nothing for everyone else.
 */
export function ConnectedProsBlock({ companies }: Props): ReactElement | null {
    if (companies.length === 0) return null;
    return (
        <BentoTile col={{ base: 12 }}>
            <div className="flex items-start gap-2.5">
                <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-portal-accent-soft text-foreground">
                    <IconUserCheck size={16} stroke={1.75} />
                </span>
                <div>
                    <h2 className="font-display text-base font-semibold tracking-tight text-foreground">
                        {companies.length === 1 ? 'Your pro' : 'Your pros'}
                    </h2>
                    <p className="mt-0.5 text-xs text-muted-foreground">
                        Their quotes, appointments, and invoices show up in your account.
                    </p>
                </div>
            </div>
            <ul className="mt-3 divide-y divide-border/60">
                {companies.map((c) => (
                    <Row key={c.id} company={c} />
                ))}
            </ul>
        </BentoTile>
    );
}

function Row({ company }: { company: ConnectedCompany }) {
    return (
        <li className="py-3 last:pb-0 sm:flex sm:items-center sm:justify-between sm:gap-3">
            <div className="flex min-w-0 items-center gap-2.5">
                <CompanyAvatar company={company} size="sm" />
                <div className="min-w-0">
                    <p className="truncate text-sm font-medium text-foreground">{company.name}</p>
                    {company.service && <p className="truncate text-xs text-muted-foreground">{company.service}</p>}
                </div>
            </div>
            {(company.phone || company.email) && (
                <div className="mt-3 flex flex-wrap gap-2 sm:mt-0 sm:shrink-0">
                    {company.phone && (
                        <Button asChild size="sm" variant="outline" className="h-11 gap-1.5 sm:h-9">
                            <a href={`tel:${company.phone.replace(/[^\d+]/g, '')}`}>
                                <IconPhone size={14} stroke={1.75} />
                                {formatPhone(company.phone)}
                            </a>
                        </Button>
                    )}
                    {company.email && (
                        <Button asChild size="sm" variant="outline" className="h-11 gap-1.5 sm:h-9">
                            <a href={`mailto:${company.email}`}>
                                <IconMail size={14} stroke={1.75} />
                                Email
                            </a>
                        </Button>
                    )}
                </div>
            )}
        </li>
    );
}
