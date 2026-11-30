import { Head, router } from '@inertiajs/react';
import { toast } from 'sonner';
import { useEffect, useRef, useState, type ReactElement } from 'react';
import { Check, X, ExternalLink, TrendingUp, TrendingDown, Search } from 'lucide-react';
import { Shell } from '@/admin/layouts/shell';
import { Badge } from '@/admin/ui/badge';
import { Button } from '@/admin/ui/button';
import { EmptyState } from '@/admin/patterns/empty-state';
import { formatDate } from '@/admin/lib/formatters';

/**
 * Researched rates, waiting for someone who knows the trade. Nobody can judge "0.0700 hours per square foot". Everybody
 * can judge "800 square feet of tile: $2,902 today, $3,231 if you approve this". More in
 * docs/internal/audit/RateApprovals.tsx.md.
 */

interface Candidate {
    id: number;
    slug: string;
    trade: string;
    action: string;
    unit: string;
    sample_label: string;
    confidence: number;
    researched_at: string | null;
    sources: string[];
    notes: string;
    now: { hours_per_unit: number; hours: number; price: number };
    proposed: { hours_per_unit: number; hours: number; price: number };
    change_pct: number;
    hourly_rate: number;
}

const money = (n: number) => `$${n.toLocaleString('en-US')}`;

/**
 * A hostname, or the raw string. `new URL()` throws on anything malformed, and these come from a free-text column
 * written by a model, one bad line would take down the whole page through the error boundary.
 */
const hostOf = (url: string) => {
    try {
        return new URL(url).hostname.replace('www.', '');
    } catch {
        return url.slice(0, 40);
    }
};

/** High confidence is four sources agreeing; low is one page and a guess. */
function ConfidenceBadge({ value }: { value: number }) {
    // `tone`, not `variant`. Badge has no variant prop, so it leaked to the DOM as a raw attribute and all three levels
    // rendered as the same grey pill, the one signal separating "four sources agree" from "one page and a guess" was
    // dead on arrival.
    if (value >= 0.8) return <Badge tone="success">Strong evidence</Badge>;
    if (value >= 0.55) return <Badge tone="warning">Worth a look</Badge>;
    return <Badge tone="neutral">Thin evidence</Badge>;
}

function CandidateHead({ candidate }: { candidate: Candidate }): ReactElement {
    return (
        <div className="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h3 className="text-base font-semibold capitalize">
                    {candidate.action} {candidate.trade}
                </h3>
                <p className="mt-0.5 text-sm text-[hsl(var(--v2-fg-subtle))]">
                    Checked {candidate.researched_at ? formatDate(candidate.researched_at) : 'recently'} ·{' '}
                    {candidate.sources.length} source
                    {candidate.sources.length === 1 ? '' : 's'}
                </p>
            </div>
            <ConfidenceBadge value={candidate.confidence} />
        </div>
    );
}

/** The comparison, in money, for a job someone can picture. */
function Comparison({ candidate }: { candidate: Candidate }): ReactElement {
    const up = candidate.change_pct > 0;
    // A big swing deserves a second look before it changes what customers are
    // quoted, so it is called out rather than left for the reader to compute.
    const large = Math.abs(candidate.change_pct) >= 30;
    return (
        <div className="mt-4 flex flex-wrap items-center gap-4 rounded-lg bg-[hsl(var(--v2-surface-1))] p-4">
            <div>
                <p className="text-xs text-[hsl(var(--v2-fg-subtle))]">Today · {candidate.sample_label}</p>
                <p className="text-xl font-semibold tabular-nums">{money(candidate.now.price)}</p>
                <p className="text-xs text-[hsl(var(--v2-fg-subtle))]">{candidate.now.hours} hrs</p>
            </div>

            <div className="text-[hsl(var(--v2-fg-subtle))]">→</div>

            <div>
                <p className="text-xs text-[hsl(var(--v2-fg-subtle))]">If you approve</p>
                <p className="text-xl font-semibold tabular-nums">{money(candidate.proposed.price)}</p>
                <p className="text-xs text-[hsl(var(--v2-fg-subtle))]">{candidate.proposed.hours} hrs</p>
            </div>

            {/*
             * Tokens, not raw Tailwind, this was the only page in the admin using the palette directly, so its
             * green did not match the Badge or the StatCard inches away. And no alarm colour for a rise: for the
             * man who owns the business, charging more is not bad news.
             */}
            <div className="ml-auto flex items-center gap-1.5 text-sm font-medium text-[hsl(var(--v2-fg))]">
                {up ? <TrendingUp className="h-4 w-4" /> : <TrendingDown className="h-4 w-4" />}
                {up ? '+' : ''}
                {candidate.change_pct}%
                {large ? (
                    <span className="ml-1 text-xs font-normal text-[hsl(var(--v2-fg-subtle))]">
                        (big change, worth checking)
                    </span>
                ) : null}
            </div>
        </div>
    );
}

function Sources({ candidate }: { candidate: Candidate }): ReactElement {
    const [showWorking, setShowWorking] = useState(false);
    return (
        <>
            <div className="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2">
                {candidate.sources.slice(0, 4).map((url) => (
                    <a
                        key={url}
                        href={url}
                        target="_blank"
                        rel="noreferrer"
                        className="inline-flex items-center gap-1 text-sm text-[hsl(var(--v2-fg))] hover:underline"
                    >
                        {hostOf(url)}
                        <ExternalLink className="h-3 w-3" />
                    </a>
                ))}

                <button
                    type="button"
                    onClick={() => {
                        setShowWorking((v) => !v);
                    }}
                    aria-expanded={showWorking}
                    aria-controls={`working-${String(candidate.id)}`}
                    className="rounded text-sm text-[hsl(var(--v2-fg))] outline-none hover:underline focus-visible:ring-2 focus-visible:ring-[hsl(var(--v2-fg))]"
                >
                    {showWorking ? 'Hide how it was worked out' : 'How it was worked out'}
                </button>
            </div>

            {showWorking && (
                <pre
                    id={`working-${String(candidate.id)}`}
                    className="mt-3 max-h-52 overflow-auto rounded-lg bg-[hsl(var(--v2-surface-1))] p-3 text-xs whitespace-pre-wrap text-[hsl(var(--v2-fg-subtle))]"
                >
                    {candidate.notes}
                </pre>
            )}
            {showWorking ? (
                <pre
                    id={`working-${String(candidate.id)}`}
                    className="mt-3 max-h-52 overflow-auto rounded-lg bg-[hsl(var(--v2-surface-1))] p-3 text-xs whitespace-pre-wrap text-[hsl(var(--v2-fg-subtle))]"
                >
                    {candidate.notes}
                </pre>
            ) : null}
        </>
    );
}

function RejectNote({
    candidateId,
    note,
    onNote,
    onSubmit,
    onCancel,
}: {
    candidateId: number;
    note: string;
    onNote: (note: string) => void;
    onSubmit: () => void;
    onCancel: () => void;
}): ReactElement {
    const inputRef = useRef<HTMLInputElement>(null);
    useEffect(() => {
        inputRef.current?.focus();
    }, []);
    return (
        <div className="mt-3">
            <label htmlFor={`why-${String(candidateId)}`} className="text-sm text-[hsl(var(--v2-fg-muted))]">
                Why? Optional, and it stays on the rate.
            </label>
            <input
                id={`why-${String(candidateId)}`}
                value={note}
                ref={inputRef}
                onChange={(e) => {
                    onNote(e.target.value);
                }}
                onKeyDown={(e) => {
                    if (e.key === 'Enter') onSubmit();
                    if (e.key === 'Escape') onCancel();
                }}
                placeholder="e.g. that is an installed price, not labour"
                className="mt-1 w-full rounded-lg border border-[hsl(var(--v2-border-strong))] bg-[hsl(var(--v2-surface-1))] px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-[hsl(var(--v2-fg))]"
            />
        </div>
    );
}

function Decision({ candidate }: { candidate: Candidate }): ReactElement {
    const [busy, setBusy] = useState(false);
    const [rejecting, setRejecting] = useState(false);
    const [note, setNote] = useState('');
    const act = (verb: 'approve' | 'reject', note = ''): void => {
        setBusy(true);
        // The note travels: the controller appends it to the parent row's history, where a row rejected twice for the
        // same thing shows its band is wrong.
        router.post(`/dashboard/v2/rates/${String(candidate.id)}/${verb}`, verb === 'reject' && note ? { note } : {}, {
            preserveScroll: true,
            // Approving and rejecting must not look identical: approving deletes the candidate and cannot be undone, so
            // the result says which button was pressed.
            onSuccess: (page) => {
                const flash = page.props['flash'] as { error?: string; success?: string } | undefined;
                if (flash?.error) toast.error(flash.error);
                else if (flash?.success) toast.success(flash.success);
                else toast.success(verb === 'approve' ? 'Rate approved' : 'Research discarded');
            },
            onError: () => toast.error('That did not go through. Try again.'),
            onFinish: () => {
                setBusy(false);
            },
        });
    };

    return (
        <>
            <div className="mt-4 flex flex-col gap-3 sm:flex-row">
                <Button
                    className="w-full sm:w-auto"
                    onClick={() => {
                        act('approve');
                    }}
                    disabled={busy}
                    aria-label={`Use ${money(candidate.proposed.price)} for ${candidate.action} ${candidate.trade}`}
                >
                    <Check className="mr-1.5 h-4 w-4" />
                    Use {money(candidate.proposed.price)}
                </Button>
                <Button
                    variant="outline"
                    className="w-full sm:w-auto"
                    onClick={() => {
                        if (rejecting) act('reject', note);
                        else setRejecting(true);
                    }}
                    disabled={busy}
                    aria-label={`Discard this research and keep ${money(candidate.now.price)} for ${candidate.action} ${candidate.trade}`}
                >
                    <X className="mr-1.5 h-4 w-4" />
                    {rejecting ? 'Confirm discard' : `Discard, keep ${money(candidate.now.price)}`}
                </Button>
            </div>

            {/*
             * Asked on the way out, not before: the reason is genuinely optional, and a required field between a
             * reviewer and a button they press twenty times is how a queue stops getting reviewed. Two rejections for
             * the same reason are worth reading, though, so there has to be somewhere to write it.
             */}
            {rejecting ? (
                <RejectNote
                    candidateId={candidate.id}
                    note={note}
                    onNote={setNote}
                    onSubmit={() => {
                        act('reject', note);
                    }}
                    onCancel={() => {
                        setRejecting(false);
                    }}
                />
            ) : null}
        </>
    );
}

function CandidateCard({ candidate }: { candidate: Candidate }): ReactElement {
    return (
        <div className="rounded-xl border border-[hsl(var(--v2-border-strong))] bg-[hsl(var(--v2-surface-0))] p-5">
            <CandidateHead candidate={candidate} />
            <Comparison candidate={candidate} />
            <Sources candidate={candidate} />
            {/*
             * Wrapping, full-width on phones, and the figure inside the label. At 375px these sat on one nowrap row
             * and the second button ran 36px past the card and 12px off the screen. More in
             * docs/internal/audit/RateApprovals.tsx.md.
             */}
            <Decision candidate={candidate} />
        </div>
    );
}

export default function RateApprovals({
    candidates,
    stats,
}: {
    candidates: Candidate[];
    stats: { waiting: number; approved: number; total: number };
}): ReactElement {
    return (
        <Shell
            breadcrumbs={[{ label: 'Rate approvals' }]}
            title="Rate approvals"
            subtitle="We look up how long jobs take and file what we find here. Nothing on this page changes a customer quote until you approve it."
        >
            <Head title="Rate approvals" />

            <div className="space-y-6">
                <p className="text-sm text-[hsl(var(--v2-fg-subtle))]">
                    {stats.approved} approved so far · {stats.total} rates in use
                </p>

                {candidates.length === 0 ? (
                    <EmptyState
                        icon={Search}
                        title="Nothing waiting"
                        description="Rates get checked again when a customer asks about that trade and the figure on file has gone stale. Quotes keep using what is already approved."
                    />
                ) : (
                    <div className="space-y-4">
                        {candidates.map((c) => (
                            <CandidateCard key={c.id} candidate={c} />
                        ))}
                    </div>
                )}
            </div>
        </Shell>
    );
}
