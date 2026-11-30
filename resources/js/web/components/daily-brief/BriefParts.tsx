import { useState, type ReactElement } from 'react';
import { AlertTriangle, Calendar, Clock, Star, Zap } from 'lucide-react';
import { KpiStatCard } from '@/components/shared/KpiStatCard';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { StatusBadge } from '@/components/ui/StatusBadge';
import EmptyState from '@/components/ui/EmptyState';
import { formatAppointmentTime } from '@/lib/formatters';
import { isOnlyANumber } from '@/lib/phone';
import { cn } from '@/lib/utils';
import { JobActions } from '@/web/components/shared/JobActions';
import { TextsOffBadge } from '@/web/components/shared/TextsOff';
import type { Appt, Quest, Stats, ToClose } from './types';

// Strip legacy emoji prefixes on quest titles so the /daily-briefing surface
// reads as clean typography like the rest of the v2 contractor portal.
const EMOJI_PREFIX_RE =
    /^\s*(?:\p{Extended_Pictographic}|\p{Emoji_Presentation}|[\u2600-\u27BF])[\uFE00-\uFE0F\u200D]?\s*/u;
const clean = (s?: string | null): string => (s ? s.replace(EMOJI_PREFIX_RE, '').trimStart() : '');

/** When a job is: earlier today shows the hour alone, as the day is today. */
function whenOf(job: { scheduled_at: string | null; earlier_today?: boolean | undefined }): string {
    if (!job.scheduled_at) return 'Not scheduled yet';
    return job.earlier_today
        ? `Earlier today, ${formatAppointmentTime(job.scheduled_at, { hour: 'numeric', minute: '2-digit' })}`
        : formatAppointmentTime(job.scheduled_at);
}

/**
 * The day and who, under a job. Beside the status on a phone, one line cut
 * "(601) 555-3004" to "(601) 5…", the number the badge says to call: there the
 * customer has their own line. A name longer than it ends in "…"; a number never does.
 */
function When({ at, who }: { at: string; who?: string | null | undefined }): ReactElement {
    return (
        <p className="text-xs text-muted-foreground">
            <span className="whitespace-nowrap">{at}</span>
            {who ? (
                <>
                    {/* One line from sm up; on a phone the customer has the line under it, and no dot hangs at an end. */}
                    <span className="hidden sm:inline"> · </span>
                    <span
                        className={cn(
                            'block sm:inline',
                            isOnlyANumber(who)
                                ? 'whitespace-nowrap'
                                : 'max-w-full truncate sm:inline-block sm:align-bottom',
                        )}
                    >
                        {who}
                    </span>
                </>
            ) : null}
        </p>
    );
}

function ToCloseRow({ job, onChange }: { job: ToClose; onChange: (job: ToClose) => void }): ReactElement {
    return (
        <li className="flex flex-col gap-3 px-5 py-3 sm:flex-row sm:items-center sm:justify-between">
            <div className="min-w-0">
                {/* A block, so a long title wraps inside the row's padding; truncate did nothing on an inline link. */}
                <a
                    href={`/portal/contractor/projects/${String(job.id)}`}
                    className="line-clamp-2 block text-sm font-medium break-words text-foreground hover:underline"
                >
                    {job.title}
                </a>
                <When at={whenOf(job)} who={job.customer?.name} />
                {job.customer?.texts_off ? (
                    <div className="mt-1">
                        <TextsOffBadge />
                    </div>
                ) : null}
                {/* Still its day: under its time, so its two buttons line up with every other row's. */}
                <JobActions job={job} part="later" onChange={onChange} />
            </div>
            <JobActions job={job} inline part="close" onChange={onChange} />
        </li>
    );
}

/** The jobs whose time passed while still open; the ones closed here leave the list and the count. */
export function ToCloseCard({ initial, total }: { initial: ToClose[]; total: number }): ReactElement | null {
    const [toClose, setToClose] = useState(initial);
    const [closedHere, setClosedHere] = useState(0);
    // Closed, started or moved from here: it is not one to close any more.
    const leaveToClose = (updated: ToClose): void => {
        if (updated.past_due) return;
        setToClose((prev) => prev.filter((j) => j.id !== updated.id));
        setClosedHere((n) => n + 1);
    };
    const stillToClose = Math.max(0, total - closedHere);
    if (toClose.length === 0) return null;
    return (
        <Card className="mb-4 border-border">
            <CardHeader className="py-4">
                <CardTitle className="flex items-center gap-2 text-base font-semibold">
                    <AlertTriangle className="h-4 w-4 text-warning-ink" aria-hidden />
                    To close
                </CardTitle>
                <CardDescription>
                    The time for these jobs has passed. Say how each one went; a job left open is cancelled on its own
                    after two weeks.
                </CardDescription>
            </CardHeader>
            <CardContent className="p-0">
                <ul className="divide-y divide-border">
                    {toClose.map((job) => (
                        <ToCloseRow key={job.id} job={job} onChange={leaveToClose} />
                    ))}
                </ul>
                {stillToClose > toClose.length ? (
                    <div className="border-t border-border px-5 py-3">
                        <a
                            href="/portal/contractor/projects?status=past_due"
                            className="text-sm font-medium text-foreground hover:underline"
                        >
                            See all {stillToClose} to close
                        </a>
                    </div>
                ) : null}
            </CardContent>
        </Card>
    );
}

export function BriefStats({ stats }: { stats: Stats }): ReactElement {
    return (
        <div className="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
            <KpiStatCard label="Jobs today" value={stats.scheduled ?? 0} icon={Calendar} accentColor="indigo" />
            <KpiStatCard label="Under way" value={stats.in_progress ?? 0} icon={Clock} accentColor="sky" />
            <KpiStatCard label="Done today" value={stats.completed_today ?? 0} icon={Zap} accentColor="emerald" />
            <KpiStatCard
                label="Rating"
                value={stats.avg_rating ? stats.avg_rating.toFixed(1) : 'None yet'}
                icon={Star}
                accentColor="amber"
            />
        </div>
    );
}

function UpcomingRow({ a }: { a: Appt }): ReactElement {
    return (
        <li className="flex items-center justify-between gap-3 px-5 py-2.5">
            <div className="flex min-w-0 items-center gap-3">
                <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-muted text-foreground">
                    <Calendar className="h-4 w-4" />
                </div>
                <div className="min-w-0">
                    <p className="truncate text-sm font-medium text-foreground">{a.title}</p>
                    <When
                        at={
                            a.earlier_today
                                ? `Earlier today, ${formatAppointmentTime(a.scheduled_at, { hour: 'numeric', minute: '2-digit' })}`
                                : formatAppointmentTime(a.scheduled_at)
                        }
                        who={a.customer}
                    />
                    {/* Under the job, as in To close: beside the status, on a phone, it cut the job and its day. */}
                    {a.texts_off ? (
                        <div className="mt-1">
                            <TextsOffBadge />
                        </div>
                    ) : null}
                </div>
            </div>
            <span className="shrink-0">
                <StatusBadge status={a.status} size="sm" />
            </span>
        </li>
    );
}

/** The portal's one empty look, with the next step and the other way to get work. */
function NothingComingUp(): ReactElement {
    return (
        <div className="px-5 pb-5">
            <EmptyState
                icon={<Calendar className="h-6 w-6" />}
                title="Nothing coming up"
                description="Your calendar is clear. Schedule a job, or take one that another pro passed on."
                action={
                    // Two ways forward, one above the other at the same width.
                    <div className="grid w-full gap-2">
                        <Button asChild className="h-10 w-full">
                            <a href="/portal/contractor/quick-schedule">Schedule a job</a>
                        </Button>
                        <Button variant="outline" asChild className="h-10 w-full">
                            <a href="/portal/contractor/referrals">See jobs from other pros</a>
                        </Button>
                    </div>
                }
            />
        </div>
    );
}

export function ComingUp({ upcoming }: { upcoming: Appt[] }): ReactElement {
    return (
        <Card className="lg:col-span-2">
            <CardHeader className="py-4">
                <CardTitle className="text-base font-semibold">Coming up</CardTitle>
            </CardHeader>
            <CardContent className="p-0">
                {upcoming.length === 0 ? (
                    <NothingComingUp />
                ) : (
                    <ul className="divide-y divide-border">
                        {upcoming.slice(0, 10).map((a) => (
                            <UpcomingRow key={a.id} a={a} />
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}

export function ActiveQuests({ quests }: { quests: Quest[] }): ReactElement {
    return (
        <Card>
            <CardHeader className="py-4">
                <CardTitle className="text-base font-semibold">Active quests</CardTitle>
            </CardHeader>
            <CardContent className="space-y-3 p-4 pt-0">
                {quests.slice(0, 3).map((q) => (
                    <div key={q.id}>
                        <div className="flex items-center justify-between gap-3">
                            <p className="truncate text-sm font-medium text-foreground">{clean(q.title) || 'Quest'}</p>
                            {q.xp_reward ? (
                                <span className="shrink-0 text-xs font-semibold text-foreground tabular-nums">
                                    +{q.xp_reward} XP
                                </span>
                            ) : null}
                        </div>
                        <div className="mt-1 h-1.5 w-full overflow-hidden rounded-full bg-muted">
                            <div
                                className="h-full bg-primary"
                                style={{ width: `${String(Math.min(100, q.progress ?? 0))}%` }}
                            />
                        </div>
                    </div>
                ))}
                <Button variant="ghost" size="sm" className="mt-1 w-full" asChild>
                    <a href="/portal/contractor/quests">Open quests</a>
                </Button>
            </CardContent>
        </Card>
    );
}
