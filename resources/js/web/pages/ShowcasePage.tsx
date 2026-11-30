import type { ReactElement } from 'react';
import { useEffect, useState } from 'react';
import { ArrowRight, ImageIcon } from 'lucide-react';
import { GlassNavbar } from '@/web/components/landing/GlassNavbar';
import { FooterExtended } from '@/components/shared/FooterExtended';
import { readJson } from '@/lib/json';
import { FilterPill, JobCard, Notice, SkeletonGrid, type Job } from '@/web/components/showcase/ShowcaseParts';

interface Wall {
    /** The state this answer is for; while another is asked for, the page shows it loading. */
    for: string | null;
    jobs: Job[] | 'error';
    states: string[];
}

/** The finished jobs, for one state or all of them; a changed filter stops the last request. */
function useWall(state: string | null): { status: 'loading' | 'ready' | 'error'; jobs: Job[]; states: string[] } {
    const [wall, setWall] = useState<Wall | null>(null);
    useEffect(() => {
        const abort = new AbortController();
        const load = async (): Promise<void> => {
            try {
                const r = await fetch(`/api/public/showcase${state ? `?state=${state}` : ''}`, {
                    headers: { Accept: 'application/json' },
                    signal: abort.signal,
                });
                if (!r.ok) throw new Error(String(r.status));
                const body = await readJson<{ data?: Job[]; meta?: { states?: string[] } }>(r);
                // Only replace the filter list when unfiltered, or narrowing to one state would leave that state as
                // the only choice on offer.
                setWall((prev) => ({
                    for: state,
                    jobs: body.data ?? [],
                    states: state ? (prev?.states ?? []) : (body.meta?.states ?? []),
                }));
            } catch {
                if (!abort.signal.aborted)
                    setWall((prev) => ({ for: state, jobs: 'error', states: prev?.states ?? [] }));
            }
        };
        void load();
        return () => {
            abort.abort();
        };
    }, [state]);
    if (wall?.for !== state) return { status: 'loading', jobs: [], states: wall?.states ?? [] };
    if (wall.jobs === 'error') return { status: 'error', jobs: [], states: wall.states };
    return { status: 'ready', jobs: wall.jobs.filter((j) => j.price !== null), states: wall.states };
}

function StateFilters({
    states,
    current,
    onPick,
}: {
    states: string[];
    current: string | null;
    onPick: (s: string | null) => void;
}): ReactElement {
    return (
        <div role="group" aria-label="Filter by state" className="mb-8 flex flex-wrap items-center gap-2">
            <FilterPill
                active={current === null}
                onClick={() => {
                    onPick(null);
                }}
            >
                All states
            </FilterPill>
            {states.map((s) => (
                <FilterPill
                    key={s}
                    active={current === s}
                    onClick={() => {
                        onPick(s);
                    }}
                >
                    {s}
                </FilterPill>
            ))}
        </div>
    );
}

/** An empty wall is one card with one way forward, not a notice above a second card. */
function EmptyWall(): ReactElement {
    return (
        <div className="rounded-2xl border border-dashed border-border bg-card px-6 py-14 text-center">
            <span className="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-muted text-muted-foreground">
                <ImageIcon className="h-6 w-6" aria-hidden="true" />
            </span>
            <p className="mt-4 text-lg font-semibold tracking-tight">No finished jobs posted yet</p>
            <p className="mx-auto mt-2 max-w-md text-muted-foreground">
                Pros post a job here once it’s done, with before and after photos and the price they charged.
            </p>
            <a
                href="/"
                className="mt-6 inline-flex items-center gap-2 rounded-full bg-foreground px-6 py-3 text-sm font-semibold text-background transition-transform focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none"
            >
                Get a price for your job
                <ArrowRight className="h-4 w-4" aria-hidden="true" />
            </a>
        </div>
    );
}

function Cta(): ReactElement {
    return (
        <section className="mt-16 flex flex-col gap-5 rounded-2xl border border-border bg-card p-7 sm:p-9 md:flex-row md:items-center md:justify-between">
            <div>
                <h2 className="text-xl font-bold tracking-tight sm:text-2xl">Want a price for yours?</h2>
                <p className="mt-2 max-w-xl text-muted-foreground">
                    Send a photo of the problem and your ZIP, and Homie gives you a price range and open times.
                </p>
            </div>
            <a
                href="/"
                className="inline-flex shrink-0 items-center gap-2 self-start rounded-full bg-foreground px-6 py-3 text-sm font-semibold text-background transition-transform focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none md:self-center"
            >
                Describe your job
                <ArrowRight className="h-4 w-4" aria-hidden="true" />
            </a>
        </section>
    );
}

function WallBody({
    status,
    priced,
    state,
}: {
    status: 'loading' | 'ready' | 'error';
    priced: Job[];
    state: string | null;
}): ReactElement {
    if (status === 'loading') return <SkeletonGrid />;
    if (status === 'error') {
        return (
            <Notice title="We couldn’t load the work right now." body="Refresh the page, or come back in a minute." />
        );
    }
    if (priced.length === 0 && state) {
        return <Notice title={`No finished jobs from ${state} yet.`} body="Try another state, or see all of them." />;
    }
    if (priced.length === 0) return <EmptyWall />;
    return (
        <div className="grid gap-6 sm:grid-cols-2">
            {priced.map((job) => (
                <JobCard key={job.id} job={job} />
            ))}
        </div>
    );
}

/**
 * The public wall of finished work. Each job shows its final price and the state the work took place in, so a reader
 * knows the price may not hold in their city. The state sits next to the price, because a number without a place
 * reads as a false fence price to somebody in California.
 */
export default function ShowcasePage(): ReactElement {
    const [state, setState] = useState<string | null>(null);
    const { status, jobs: priced, states } = useWall(state);
    const hasWork = status !== 'ready' || priced.length > 0;
    return (
        <div className="min-h-screen bg-background text-foreground">
            <GlassNavbar />
            <main className="mx-auto w-full max-w-7xl px-4 pt-28 pb-24 sm:px-6 lg:px-8">
                <header className="mb-10 max-w-2xl">
                    <p className="mb-3 text-xs font-bold tracking-[0.16em] text-foreground uppercase">Finished jobs</p>
                    <h1 className="text-3xl leading-tight font-bold tracking-tight text-balance sm:text-4xl md:text-5xl">
                        Jobs our pros finished, and what they charged.
                    </h1>
                    {/* The instructions only make sense when there are photos below them. */}
                    {hasWork ? (
                        <p className="mt-4 text-base leading-relaxed text-muted-foreground sm:text-lg">
                            Each one is a job a pro here finished and posted, with before and after photos. Drag the
                            seam to see the change. Each price is the one the pro recorded for that job, and each one
                            says which state the work was done in, because labor does not cost the same everywhere.
                        </p>
                    ) : null}
                </header>
                {states.length > 1 ? <StateFilters states={states} current={state} onPick={setState} /> : null}
                <div aria-live="polite" aria-busy={status === 'loading'}>
                    <WallBody status={status} priced={priced} state={state} />
                </div>
                {hasWork || state ? <Cta /> : null}
            </main>
            <FooterExtended />
        </div>
    );
}
