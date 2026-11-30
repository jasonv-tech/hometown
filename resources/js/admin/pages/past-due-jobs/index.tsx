import type { ReactElement } from 'react';
import * as React from 'react';
import { Head, router } from '@inertiajs/react';
import { Check, CircleSlash, ClipboardCheck, RotateCcw } from 'lucide-react';
import { toast } from 'sonner';
import { Shell } from '@/admin/layouts/shell';
import { Badge } from '@/admin/ui/badge';
import { Button } from '@/admin/ui/button';
import { Card } from '@/admin/ui/card';
import { Checkbox } from '@/admin/ui/checkbox';
import { EmptyState } from '@/admin/patterns/empty-state';
import { cn } from '@/admin/lib/cn';

interface Job {
    id: number;
    title: string;
    scheduled_at: string | null;
    scheduled_label: string | null;
    pro: string;
    pro_id: number;
    customer: string | null;
    address: string | null;
    value: number | null;
    status: string;
}

interface CheckedJob extends Job {
    answer: 'done' | 'not_done';
    answered_at: string | null;
}

interface Props {
    jobs: Job[];
    checked: CheckedJob[];
}

const dollars = (value: number): string =>
    value.toLocaleString('en-US', { style: 'currency', currency: 'USD', maximumFractionDigits: 0 });

/** A refusal comes back as a flash on a visit Inertia counts as a success: read the flash. */
function flashToast(page: { props: Record<string, unknown> }): void {
    const flash = page.props['flash'] as { error?: string; success?: string } | undefined;
    if (flash?.error) toast.error(flash.error);
    else if (flash?.success) toast.success(flash.success);
}

function post(url: string, data: Record<string, unknown> = {}, onDone?: () => void): void {
    router.post(url, data as never, {
        preserveScroll: true,
        onSuccess: (page) => {
            flashToast(page);
            onDone?.();
        },
        onError: () => toast.error('That did not save. Reload the page and try again.'),
    });
}

function JobRow({
    job,
    selected,
    onSelect,
}: {
    job: Job;
    selected: boolean;
    onSelect: (on: boolean) => void;
}): ReactElement {
    const [busy, setBusy] = React.useState(false);
    const answer = (verb: 'done' | 'not-done'): void => {
        setBusy(true);
        post(`/dashboard/v2/past-due-jobs/${String(job.id)}/${verb}`, {}, () => {
            setBusy(false);
        });
    };
    const where = [job.customer, job.address].filter(Boolean).join(' · ');

    return (
        <li
            className={cn(
                'grid grid-cols-[auto_1fr] gap-x-3 gap-y-3 px-4 py-4 sm:grid-cols-[auto_1fr_auto] sm:items-center sm:px-5',
                selected && 'bg-[hsl(var(--v2-primary-soft)/0.5)]',
            )}
        >
            <Checkbox
                aria-label={`Select ${job.title}`}
                checked={selected}
                onChange={(e) => {
                    onSelect(e.target.checked);
                }}
                className="mt-1 sm:mt-0"
            />
            <div className="min-w-0">
                <p className="text-[13px] font-medium text-[hsl(var(--v2-fg-muted))] tabular-nums">{job.scheduled_label}</p>
                <p className="mt-0.5 truncate font-medium">{job.title}</p>
                <p className="mt-0.5 truncate text-sm text-[hsl(var(--v2-fg-muted))]">
                    {job.pro}
                    {where ? ` · ${where}` : ''}
                </p>
            </div>
            <div className="col-span-2 flex flex-wrap items-center gap-2 sm:col-span-1 sm:justify-end">
                <span className="mr-auto text-sm font-semibold tabular-nums sm:mr-2">
                    {job.value === null ? <span className="font-normal text-[hsl(var(--v2-fg-muted))]">No price</span> : dollars(job.value)}
                </span>
                <Button
                    size="sm"
                    disabled={busy}
                    onClick={() => {
                        answer('done');
                    }}
                >
                    <Check /> It was done
                </Button>
                <Button
                    size="sm"
                    variant="outline"
                    disabled={busy}
                    onClick={() => {
                        answer('not-done');
                    }}
                >
                    <CircleSlash /> Didn&rsquo;t happen
                </Button>
            </div>
        </li>
    );
}

/** The jobs whose day passed and nobody closed: the team says which were done, one at a time or several at once. */
export default function PastDueJobs({ jobs, checked }: Props): ReactElement {
    const pros = React.useMemo(() => {
        const byPro = new Map<number, { id: number; name: string; count: number }>();
        for (const job of jobs) {
            const row = byPro.get(job.pro_id) ?? { id: job.pro_id, name: job.pro, count: 0 };
            row.count += 1;
            byPro.set(job.pro_id, row);
        }
        return [...byPro.values()].sort((a, b) => b.count - a.count);
    }, [jobs]);
    const [pro, setPro] = React.useState<number | null>(null);
    const [selected, setSelected] = React.useState<Set<number>>(new Set());
    const shown = pro === null ? jobs : jobs.filter((j) => j.pro_id === pro);
    const shownValue = shown.reduce((sum, j) => sum + (j.value ?? 0), 0);
    const picked = shown.filter((j) => selected.has(j.id));

    // A job that left the list (answered here or by its pro) is no longer selected.
    React.useEffect(() => {
        setSelected((now) => new Set([...now].filter((id) => jobs.some((j) => j.id === id))));
    }, [jobs]);

    const answerPicked = (answer: 'done' | 'not_done'): void => {
        post('/dashboard/v2/past-due-jobs/bulk', { ids: picked.map((j) => j.id), answer }, () => {
            setSelected(new Set());
        });
    };
    const allShown = shown.length > 0 && picked.length === shown.length;

    return (
        <>
            <Head title="Past-due jobs" />
            <Shell
                title="Past-due jobs"
                subtitle="Jobs whose day has passed and that nobody closed. Mark the ones that were done: they count as completed on the day they were booked for. Nothing is sent to the pro or the customer, and the pro's app picks up the change."
            >
                <div className="space-y-6">
                    {jobs.length === 0 ? (
                        <Card>
                            <EmptyState
                                icon={ClipboardCheck}
                                title="Nothing to check"
                                description="Every job whose day has passed is closed."
                            />
                        </Card>
                    ) : (
                        <Card className="overflow-hidden p-0">
                            <div className="flex flex-col gap-3 border-b border-[hsl(var(--v2-border))] px-4 py-4 sm:px-5">
                                <div className="flex flex-wrap items-baseline justify-between gap-2">
                                    <p className="text-sm">
                                        <span className="text-lg font-semibold tabular-nums">{shown.length}</span>{' '}
                                        <span className="text-[hsl(var(--v2-fg-muted))]">
                                            to check · {dollars(shownValue)} of work
                                        </span>
                                    </p>
                                    <label className="flex items-center gap-2 text-sm text-[hsl(var(--v2-fg-muted))]">
                                        <Checkbox
                                            checked={allShown}
                                            onChange={(e) => {
                                                setSelected(e.target.checked ? new Set(shown.map((j) => j.id)) : new Set());
                                            }}
                                        />
                                        Select all shown
                                    </label>
                                </div>
                                {pros.length > 1 && (
                                    <div className="flex flex-wrap gap-2" role="group" aria-label="Show the jobs of">
                                        {[{ id: null, name: 'All pros', count: jobs.length }, ...pros].map((p) => (
                                            <button
                                                key={p.id ?? 'all'}
                                                type="button"
                                                aria-pressed={pro === p.id}
                                                onClick={() => {
                                                    setPro(p.id);
                                                    setSelected(new Set());
                                                }}
                                                className={cn(
                                                    'inline-flex h-8 items-center gap-2 rounded-full border px-3 text-xs font-medium transition-colors focus-visible:ring-2 focus-visible:ring-[hsl(var(--v2-primary)/.4)] focus-visible:outline-none',
                                                    pro === p.id
                                                        ? 'border-transparent bg-[hsl(var(--v2-fg))] text-[hsl(var(--v2-surface-0))]'
                                                        : 'border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-0))] hover:bg-[hsl(var(--v2-surface-2))]',
                                                )}
                                            >
                                                {p.name}
                                                <span className="tabular-nums opacity-70">{p.count}</span>
                                            </button>
                                        ))}
                                    </div>
                                )}
                            </div>
                            <ul className="divide-y divide-[hsl(var(--v2-border))]">
                                {shown.map((job) => (
                                    <JobRow
                                        key={job.id}
                                        job={job}
                                        selected={selected.has(job.id)}
                                        onSelect={(on) => {
                                            setSelected((now) => {
                                                const next = new Set(now);
                                                if (on) next.add(job.id);
                                                else next.delete(job.id);
                                                return next;
                                            });
                                        }}
                                    />
                                ))}
                            </ul>
                        </Card>
                    )}

                    {checked.length > 0 && (
                        <section aria-labelledby="checked-title" className="space-y-3">
                            <h2 id="checked-title" className="text-sm font-semibold">
                                Checked here
                            </h2>
                            <Card className="overflow-hidden p-0">
                                <ul className="divide-y divide-[hsl(var(--v2-border))]">
                                    {checked.map((job) => (
                                        <li key={job.id} className="flex flex-wrap items-center gap-3 px-4 py-3 sm:px-5">
                                            <div className="min-w-0 flex-1">
                                                <p className="truncate text-sm font-medium">{job.title}</p>
                                                <p className="truncate text-xs text-[hsl(var(--v2-fg-muted))] tabular-nums">
                                                    {job.scheduled_label} · {job.pro}
                                                    {job.value === null ? '' : ` · ${dollars(job.value)}`}
                                                </p>
                                            </div>
                                            <Badge tone={job.answer === 'done' ? 'success' : 'neutral'}>
                                                {job.answer === 'done' ? 'Done' : 'Didn’t happen'}
                                            </Badge>
                                            <Button
                                                size="sm"
                                                variant="subtle"
                                                onClick={() => {
                                                    post(`/dashboard/v2/past-due-jobs/${String(job.id)}/undo`);
                                                }}
                                            >
                                                <RotateCcw /> Undo
                                            </Button>
                                        </li>
                                    ))}
                                </ul>
                            </Card>
                        </section>
                    )}
                </div>

                {picked.length > 0 && (
                    <div
                        role="region"
                        aria-label="Selected jobs"
                        className="sticky bottom-4 z-10 mx-auto mt-6 flex w-fit max-w-full flex-wrap items-center gap-3 rounded-[var(--v2-radius-lg)] border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-1))] px-4 py-3 shadow-[var(--v2-shadow-lg)]"
                    >
                        <span className="text-sm font-medium tabular-nums">{picked.length} selected</span>
                        <Button
                            size="sm"
                            onClick={() => {
                                answerPicked('done');
                            }}
                        >
                            <Check /> They were done
                        </Button>
                        <Button
                            size="sm"
                            variant="outline"
                            onClick={() => {
                                answerPicked('not_done');
                            }}
                        >
                            <CircleSlash /> Didn&rsquo;t happen
                        </Button>
                    </div>
                )}
            </Shell>
        </>
    );
}
