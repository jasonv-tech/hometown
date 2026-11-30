import type { ReactElement } from 'react';
import { motion } from 'framer-motion';
import { BentoTile } from '@/components/shared/bento';
import { Button } from '@/components/ui/button';
import { IconChevronRight, IconTarget } from '@/components/icons';
import { listStagger, listItem } from '@/lib/motion';
import { initials } from '../utils';
import type { LeadLite } from '../types';
import { statusLabel } from '@/components/ui/StatusBadge';

interface Props {
    leads: LeadLite[];
}

/**
 * RecentLeadsBlock, empty state offers 3 distinct paths (copy booking link, invite, or create manually) so a brand-new
 * contractor never feels stuck.
 */
export function RecentLeadsBlock({ leads }: Props): ReactElement {
    return (
        <BentoTile col={{ base: 12, lg: 6, xl: 4 }}>
            <Header />
            {leads.length === 0 ? <EmptyState /> : <LeadList leads={leads} />}
        </BentoTile>
    );
}

function Header() {
    return (
        <div className="flex items-start justify-between gap-2">
            <div>
                <p className="text-[13px] font-semibold tracking-tight text-foreground">Recent leads</p>
                <p className="text-xs text-muted-foreground">Newest opportunities</p>
            </div>
            {/* On the title's line: a 36 px target, centred on the title instead of pushing it down. */}
            <Button asChild size="sm" variant="ghost" className="-my-2 h-9 gap-1 text-xs">
                <a href="/portal/contractor/leads">
                    All leads <IconChevronRight size={12} stroke={2} />
                </a>
            </Button>
        </div>
    );
}

function EmptyState() {
    return (
        <div className="mt-3 flex flex-col items-center gap-3 rounded-lg border border-dashed border-border/60 bg-muted/20 p-5 text-center">
            <div className="flex h-12 w-12 items-center justify-center rounded-full bg-portal-accent-soft text-foreground">
                <IconTarget size={22} stroke={1.75} />
            </div>
            <div>
                <p className="font-display text-base font-semibold text-foreground">No leads yet</p>
                <p className="mt-0.5 text-xs text-muted-foreground">
                    Share your booking page, and the requests customers send from it land here.
                </p>
            </div>
            <a
                href="/portal/contractor/leads?new=1"
                className="inline-flex min-h-8 items-center text-xs font-medium text-foreground hover:underline"
            >
                Add a lead yourself
            </a>
        </div>
    );
}

function LeadList({ leads }: { leads: LeadLite[] }) {
    return (
        <motion.ul variants={listStagger} initial="hidden" animate="visible" className="mt-3 divide-y divide-border/60">
            {leads.slice(0, 4).map((lead) => (
                <LeadRow key={lead.id} lead={lead} />
            ))}
        </motion.ul>
    );
}

function LeadRow({ lead }: { lead: LeadLite }) {
    const tone = lead.status === 'new' ? 'info' : 'neutral';
    return (
        <motion.li variants={listItem} className="flex items-center justify-between gap-3 py-2">
            <div className="flex min-w-0 items-center gap-2.5">
                <div className="flex h-8 w-8 items-center justify-center rounded-full bg-portal-accent-soft text-[11px] font-semibold text-foreground">
                    {initials(`${lead.first_name} ${lead.last_name}`)}
                </div>
                <div className="min-w-0">
                    <p className="truncate text-sm font-medium text-foreground">
                        {lead.first_name} {lead.last_name}
                    </p>
                    <p className="truncate text-[11px] text-muted-foreground">{lead.service_type ?? 'General'}</p>
                </div>
            </div>
            <span className="badge-soft" data-tone={tone}>
                {statusLabel(lead.status)}
            </span>
        </motion.li>
    );
}
