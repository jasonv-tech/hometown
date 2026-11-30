import type { ReactElement } from 'react';
import { Badge } from '@/admin/ui/badge';
import { Card, CardHeader, CardTitle, CardContent, CardDescription } from '@/admin/ui/card';
import type { ConnectionRow, ReferralRow, Reputation } from './types';

const capitalized = (word: string): string => word.charAt(0).toUpperCase() + word.slice(1);

function toNextTier(reputation: Reputation): string {
    if (!reputation.next_tier || !reputation.next_tier_min_xp) return 'Top tier reached';
    return `${(reputation.next_tier_min_xp - reputation.xp).toLocaleString()} XP to ${capitalized(reputation.next_tier)}`;
}

function ReputationFigures({ reputation }: { reputation: Reputation }): ReactElement {
    return (
        <div className="grid grid-cols-2 gap-3 text-sm md:grid-cols-4">
            <div>
                <p className="text-xs tracking-wider text-[hsl(var(--v2-fg-muted))] uppercase">Booking priority</p>
                <p
                    className="mt-1 font-semibold"
                    title="When Homie ranks pros for a job, this one’s rating counts this much more"
                >
                    {reputation.priority_boost > 1
                        ? `${String(Math.round((reputation.priority_boost - 1) * 100))}% ahead`
                        : 'Standard'}
                </p>
            </div>
            <div>
                <p className="text-xs tracking-wider text-[hsl(var(--v2-fg-muted))] uppercase">Referrals given</p>
                <p className="mt-1 font-semibold">{reputation.referrals_given}</p>
            </div>
            <div>
                <p className="text-xs tracking-wider text-[hsl(var(--v2-fg-muted))] uppercase">Referrals received</p>
                <p className="mt-1 font-semibold">{reputation.referrals_received}</p>
            </div>
            <div>
                <p className="text-xs tracking-wider text-[hsl(var(--v2-fg-muted))] uppercase">Connections</p>
                <p className="mt-1 font-semibold">{reputation.connections_count}</p>
            </div>
        </div>
    );
}

export function ReputationCard({ reputation }: { reputation: Reputation }): ReactElement {
    return (
        <Card className="mt-6">
            <CardHeader>
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <CardTitle>Reputation</CardTitle>
                        <CardDescription>
                            {reputation.xp.toLocaleString()} XP · {toNextTier(reputation)}
                        </CardDescription>
                    </div>
                    <Badge tone="success">{capitalized(reputation.tier)}</Badge>
                </div>
            </CardHeader>
            <CardContent>
                <ReputationFigures reputation={reputation} />
                {reputation.perks.length > 0 ? (
                    <div className="mt-4 border-t border-[hsl(var(--v2-border))] pt-3">
                        <p className="text-xs tracking-wider text-[hsl(var(--v2-fg-muted))] uppercase">
                            What this rank gives them
                        </p>
                        <ul className="mt-2 list-disc space-y-1 pl-5 text-sm">
                            {reputation.perks.map((p) => (
                                <li key={p}>{p}</li>
                            ))}
                        </ul>
                    </div>
                ) : null}
            </CardContent>
        </Card>
    );
}

function ReferralsCard({ referrals }: { referrals: ReferralRow[] }): ReactElement {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Recent referrals</CardTitle>
                <CardDescription>Last 10 passed / claimed jobs involving this contractor.</CardDescription>
            </CardHeader>
            <CardContent>
                <ul className="divide-y divide-[hsl(var(--v2-border))] text-sm">
                    {referrals.map((r) => (
                        <li key={r.id} className="flex items-center justify-between gap-3 py-2">
                            <div className="min-w-0">
                                <p className="truncate font-medium">{r.service}</p>
                                <p className="truncate text-xs text-[hsl(var(--v2-fg-muted))]">
                                    {r.direction === 'out' ? 'Passed to' : 'Received from'} {r.counterparty}
                                </p>
                            </div>
                            <Badge tone="neutral">{r.status}</Badge>
                        </li>
                    ))}
                </ul>
            </CardContent>
        </Card>
    );
}

function ConnectionsCard({ connections }: { connections: ConnectionRow[] }): ReactElement {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Network</CardTitle>
                <CardDescription>Active peer connections.</CardDescription>
            </CardHeader>
            <CardContent>
                <ul className="divide-y divide-[hsl(var(--v2-border))] text-sm">
                    {connections.map((c) => (
                        <li key={c.id} className="flex items-center justify-between gap-3 py-2">
                            <div className="min-w-0">
                                <p className="truncate font-medium">{c.user?.name}</p>
                                <p className="truncate text-xs text-[hsl(var(--v2-fg-muted))]">{c.user?.email}</p>
                            </div>
                            <Badge tone="neutral">Trust {c.trust_level}</Badge>
                        </li>
                    ))}
                </ul>
            </CardContent>
        </Card>
    );
}

/** The jobs passed between this pro and others, and who they are connected to: shown only when there is any. */
export function NetworkRow({
    referrals,
    connections,
}: {
    referrals: ReferralRow[];
    connections: ConnectionRow[];
}): ReactElement | null {
    if (referrals.length === 0 && connections.length === 0) return null;
    return (
        <div className="mt-6 grid grid-cols-1 gap-4 lg:grid-cols-2">
            {referrals.length > 0 ? <ReferralsCard referrals={referrals} /> : null}
            {connections.length > 0 ? <ConnectionsCard connections={connections} /> : null}
        </div>
    );
}
