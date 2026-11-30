import type { ReactElement } from 'react';
import { Building2, Mail, Phone, Tag, TrendingDown } from 'lucide-react';
import { Card, CardContent } from '@/admin/ui/card';
import { Badge } from '@/admin/ui/badge';
import { cn } from '@/admin/lib/cn';
import { formatPhone, formatRelative } from '@/admin/lib/formatters';
import {
    LIFECYCLE_LABEL,
    LIFECYCLE_TONE,
    type AggregateStats,
    type CompanyEntry,
    type TagEntry,
    type UserData,
} from './types';

function churnRiskColor(risk: number | null): string {
    if (risk === null) return 'text-[hsl(var(--v2-fg-muted))]';
    if (risk <= 0.2) return 'text-[hsl(var(--v2-success-fg))]';
    if (risk <= 0.5) return 'text-[hsl(var(--v2-warning-fg))]';
    return 'text-[hsl(var(--v2-destructive-fg))]';
}

function WhoTheyAre({ user, fullName }: { user: UserData; fullName: string }): ReactElement {
    return (
        <>
            <div className="flex items-center gap-3">
                <div className="flex size-14 items-center justify-center rounded-full bg-[hsl(var(--v2-primary-soft))] text-lg font-bold text-[hsl(var(--v2-fg))]">
                    {user.first_name.charAt(0)}
                    {user.last_name.charAt(0)}
                </div>
                <div className="min-w-0 flex-1">
                    <p className="truncate text-base font-semibold text-[hsl(var(--v2-fg))]">{fullName}</p>
                    {user.created_at ? (
                        <p className="text-xs text-[hsl(var(--v2-fg-muted))]">
                            Joined {formatRelative(user.created_at)}
                        </p>
                    ) : null}
                </div>
            </div>

            <div className="space-y-2.5 text-sm">
                <div className="flex items-center gap-2 text-[hsl(var(--v2-fg-muted))]">
                    <Mail className="size-3.5 shrink-0" />
                    <span className="truncate">{user.email}</span>
                </div>
                <div className="flex items-center gap-2 text-[hsl(var(--v2-fg-muted))]">
                    <Phone className="size-3.5 shrink-0" />
                    <span>{user.phone ? formatPhone(user.phone) : 'No phone on file'}</span>
                </div>
            </div>
        </>
    );
}

function Lifecycle({ stages }: { stages: string[] }): ReactElement {
    return (
        <div>
            <p className="mb-1.5 text-[10px] font-semibold tracking-wider text-[hsl(var(--v2-fg-muted))] uppercase">
                Lifecycle
            </p>
            <div className="flex flex-wrap gap-1">
                {stages.map((stage) => (
                    <Badge key={stage} tone={LIFECYCLE_TONE[stage] ?? 'neutral'}>
                        {LIFECYCLE_LABEL[stage] ?? stage}
                    </Badge>
                ))}
            </div>
        </div>
    );
}

/**
 * The one score the cards on the right do not show. The label above its value, as Lifecycle and Tags: side by side in
 * a narrow card they read as one phrase.
 */
function ChurnRisk({ risk }: { risk: number | null }): ReactElement {
    return (
        <div className="border-t border-[hsl(var(--v2-border))] pt-3">
            <p className="mb-1.5 flex items-center gap-1.5 text-[10px] font-semibold tracking-wider text-[hsl(var(--v2-fg-muted))] uppercase">
                <TrendingDown className="size-3" /> Risk of losing them
            </p>
            {risk !== null ? (
                <p className={cn('text-sm font-semibold tabular-nums', churnRiskColor(risk))}>
                    {Math.round(risk * 100)}%
                </p>
            ) : (
                <p className="text-sm text-[hsl(var(--v2-fg-muted))]">Not scored yet</p>
            )}
        </div>
    );
}

function Tags({ tags }: { tags: TagEntry[] }): ReactElement {
    return (
        <div className="border-t border-[hsl(var(--v2-border))] pt-3">
            <p className="mb-1.5 text-[10px] font-semibold tracking-wider text-[hsl(var(--v2-fg-muted))] uppercase">
                Tags
            </p>
            <div className="flex flex-wrap gap-1">
                {tags.map((tag) => (
                    <Badge key={tag.id} tone="neutral">
                        <Tag className="size-2.5" /> {tag.name}
                    </Badge>
                ))}
            </div>
        </div>
    );
}

function Companies({ companies }: { companies: CompanyEntry[] }): ReactElement {
    return (
        <div className="border-t border-[hsl(var(--v2-border))] pt-3">
            <p className="mb-1.5 text-[10px] font-semibold tracking-wider text-[hsl(var(--v2-fg-muted))] uppercase">
                Companies
            </p>
            <div className="space-y-1.5">
                {companies.map((c) => (
                    <div key={c.id} className="flex items-center gap-2 text-sm">
                        <Building2 className="size-3 text-[hsl(var(--v2-fg-muted))]" />
                        <span className="text-[hsl(var(--v2-fg))]">{c.name}</span>
                        {c.lifecycle_stage_label ? (
                            <Badge tone={LIFECYCLE_TONE[c.lifecycle_stage ?? ''] ?? 'neutral'}>
                                {c.lifecycle_stage_label}
                            </Badge>
                        ) : null}
                    </div>
                ))}
            </div>
        </div>
    );
}

export function ProfileCard({
    user,
    fullName,
    aggregate,
    tags,
    companies,
}: {
    user: UserData;
    fullName: string;
    aggregate: AggregateStats;
    tags: TagEntry[];
    companies: CompanyEntry[];
}): ReactElement {
    return (
        <Card>
            <CardContent className="space-y-4 pt-5">
                <WhoTheyAre user={user} fullName={fullName} />
                {aggregate.lifecycle_stages.length > 0 ? <Lifecycle stages={aggregate.lifecycle_stages} /> : null}
                <ChurnRisk risk={aggregate.avg_churn_risk} />
                {tags.length > 0 ? <Tags tags={tags} /> : null}
                {companies.length > 0 ? <Companies companies={companies} /> : null}
            </CardContent>
        </Card>
    );
}
