import type { ReactElement } from 'react';
import { Link, router } from '@inertiajs/react';
import { toast } from 'sonner';
import { Badge } from '@/admin/ui/badge';
import { Button } from '@/admin/ui/button';
import { Card, CardHeader, CardTitle, CardContent, CardDescription } from '@/admin/ui/card';
import { longDate, planSummary, type Contractor, type Plan } from './types';

const KEEP_FREE_MONTHS = [1, 3, 6, 12];

function keepFree(contractorId: number, months: number): void {
    router.post(
        `/dashboard/v2/contractors/${String(contractorId)}/keep-free`,
        { months },
        { preserveScroll: true, onSuccess: () => toast.success('Kept free') },
    );
}

function stopKeepingFree(contractorId: number): void {
    router.delete(`/dashboard/v2/contractors/${String(contractorId)}/keep-free`, {
        preserveScroll: true,
        onSuccess: () => toast.success('Free extension removed'),
    });
}

function PlanBadge({ plan }: { plan: Plan }): ReactElement {
    if (plan.paying) return <Badge tone="success">Paying</Badge>;
    if (plan.kept_free_until) return <Badge tone="primary">Kept free</Badge>;
    return <Badge tone="neutral">{plan.giveaway_active ? 'Free period' : 'No plan'}</Badge>;
}

/** Keep them free longer, or take back an extension already given. */
function KeepFree({ plan, contractor }: { plan: Plan; contractor: Contractor }): ReactElement {
    const contractorId = contractor.id;
    return plan.kept_free_until ? (
        <div className="flex flex-wrap items-center justify-between gap-3 text-sm">
            <p className="text-[hsl(var(--v2-fg-muted))]">
                They won&rsquo;t get the emails about the end of the free period.
            </p>
            <Button
                variant="outline"
                size="sm"
                onClick={() => {
                    stopKeepingFree(contractorId);
                }}
            >
                Remove the free extension
            </Button>
        </div>
    ) : (
        <div className="space-y-3">
            <p className="text-sm text-[hsl(var(--v2-fg-muted))]">
                Keep {contractor.first_name} on the full plan for free
                {plan.giveaway_active && plan.giveaway_ends ? ` after ${longDate(plan.giveaway_ends)}` : ''}:
            </p>
            <div className="flex flex-wrap gap-2">
                {KEEP_FREE_MONTHS.map((months) => (
                    <Button
                        key={months}
                        variant="outline"
                        size="sm"
                        onClick={() => {
                            keepFree(contractorId, months);
                        }}
                    >
                        {months === 12 ? '1 year' : `${String(months)} month${months > 1 ? 's' : ''}`}
                    </Button>
                ))}
            </div>
        </div>
    );
}

function NoticesNote(): ReactElement {
    return (
        <p className="mt-4 text-xs text-[hsl(var(--v2-fg-muted))]">
            Pros without a plan get three emails before the free period ends:{' '}
            <Link className="underline underline-offset-2" href="/dashboard/v2/offer-notices/14d">
                two weeks before
            </Link>
            ,{' '}
            <Link className="underline underline-offset-2" href="/dashboard/v2/offer-notices/3d">
                three days before
            </Link>{' '}
            and{' '}
            <Link className="underline underline-offset-2" href="/dashboard/v2/offer-notices/0d">
                on the day
            </Link>
            .
        </p>
    );
}

export function PlanCard({ plan, contractor }: { plan: Plan; contractor: Contractor }): ReactElement {
    return (
        <Card className="mt-6">
            <CardHeader>
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <CardTitle>Plan</CardTitle>
                        <CardDescription>{planSummary(plan)}</CardDescription>
                    </div>
                    <PlanBadge plan={plan} />
                </div>
            </CardHeader>
            {plan.paying ? null : (
                <CardContent>
                    <KeepFree plan={plan} contractor={contractor} />
                    {plan.giveaway_active && !plan.kept_free_until ? <NoticesNote /> : null}
                </CardContent>
            )}
        </Card>
    );
}
