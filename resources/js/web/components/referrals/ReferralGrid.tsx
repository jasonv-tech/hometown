import type { ReactElement, ReactNode } from 'react';
import { Share2 } from 'lucide-react';
import { motion } from 'framer-motion';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import EmptyState from '@/components/ui/EmptyState';
import { StatusBadge } from '@/components/ui/StatusBadge';
import { formatDateTime as businessDateTime } from '@/lib/formatters';
import { listItem, listStagger } from '@/lib/motion';
import { cn } from '@/lib/utils';
import type { Party, Referral } from './types';

const borderAccent: Record<string, string> = {
    open: 'border-l-info',
    claimed: 'border-l-success',
    expired: 'border-l-muted-foreground/40',
    cancelled: 'border-l-destructive',
};

export const formatTime = (iso?: string): string => (iso ? businessDateTime(iso) : '—');

const partyName = (p?: Party | null): string => (p ? `${p.first_name ?? ''} ${p.last_name ?? ''}`.trim() : '—');

/** "From Ana Ruiz → Sam Lee", or as much of it as is known. */
function routeOf(r: Referral): string {
    const from = r.from ? `From ${partyName(r.from)}` : '';
    const to = r.to ? ` → ${partyName(r.to)}` : '';
    return from + to;
}

function ReferralCard({
    referral: r,
    children,
}: {
    referral: Referral;
    children: ((r: Referral) => ReactNode) | undefined;
}): ReactElement {
    return (
        <Card
            className={cn(
                'border-l-4 shadow-sm transition-shadow hover:shadow-md',
                borderAccent[r.status] ?? 'border-l-border',
            )}
        >
            <CardHeader className="flex flex-row items-start justify-between space-y-0">
                <div className="min-w-0">
                    <CardTitle className="truncate text-sm font-semibold">
                        {r.appointment?.listing_title ?? 'Open referral'}
                    </CardTitle>
                    <CardDescription className="text-xs">
                        {formatTime(r.appointment?.scheduled_at ?? r.created_at)}
                    </CardDescription>
                </div>
                <StatusBadge status={r.status} size="sm" />
            </CardHeader>
            <CardContent className="space-y-3">
                {r.reason ? <p className="text-xs text-muted-foreground">{r.reason}</p> : null}
                <div className="flex items-center justify-between text-xs text-muted-foreground">
                    <span>{routeOf(r)}</span>
                    {r.commission_bps ? (
                        <span className="font-medium text-foreground">{(r.commission_bps / 100).toFixed(1)}%</span>
                    ) : null}
                </div>
                {children ? <div className="pt-2">{children(r)}</div> : null}
            </CardContent>
        </Card>
    );
}

export function ReferralGrid({
    referrals,
    empty,
    children,
}: {
    referrals: Referral[];
    empty: { title: string; description: string };
    children?: (r: Referral) => ReactNode;
}): ReactElement {
    if (referrals.length === 0) {
        return <EmptyState icon={<Share2 className="h-6 w-6" />} title={empty.title} description={empty.description} />;
    }
    return (
        <motion.div
            variants={listStagger}
            initial="hidden"
            animate="visible"
            className="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-3"
        >
            {referrals.map((r) => (
                <motion.div key={r.id} variants={listItem}>
                    <ReferralCard referral={r}>{children}</ReferralCard>
                </motion.div>
            ))}
        </motion.div>
    );
}
