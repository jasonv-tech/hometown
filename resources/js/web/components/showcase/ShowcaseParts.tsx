import type { ReactElement, ReactNode } from 'react';
import { MapPin } from 'lucide-react';
import { BeforeAfter } from './BeforeAfter';

interface Photo {
    url: string;
    thumb_url: string;
}

export interface Job {
    id: number;
    service: string;
    description: string | null;
    price: number | null;
    state: string | null;
    completed_at: string | null;
    before: Photo[];
    after: Photo[];
}

const money = (n: number): string =>
    new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
        maximumFractionDigits: 0,
    }).format(n);

const monthYear = (iso: string | null): string | null => {
    if (!iso) return null;
    const d = new Date(`${iso}T00:00:00`);
    return Number.isNaN(d.getTime()) ? null : d.toLocaleDateString('en-US', { month: 'long', year: 'numeric' });
};

export function JobCard({ job }: { job: Job }): ReactElement {
    const before = job.before[0]?.url;
    const after = job.after[0]?.url;
    const when = monthYear(job.completed_at);

    return (
        <article className="overflow-hidden rounded-2xl border border-border bg-card shadow-sm transition-shadow hover:shadow-md">
            {before && after ? (
                <BeforeAfter before={before} after={after} alt={job.service} />
            ) : (
                <img
                    src={after ?? before}
                    alt={job.service}
                    loading="lazy"
                    className="aspect-[4/3] w-full rounded-t-2xl object-cover"
                />
            )}

            <div className="p-5">
                <h3 className="text-lg leading-snug font-semibold tracking-tight text-balance">{job.service}</h3>

                {job.description ? (
                    <p className="mt-1.5 line-clamp-2 text-sm leading-relaxed text-muted-foreground">
                        {job.description}
                    </p>
                ) : null}

                <div className="mt-4 flex flex-wrap items-baseline gap-x-3 gap-y-1 border-t border-border pt-4">
                    {job.price !== null ? (
                        <span className="text-2xl font-bold tracking-tight text-foreground tabular-nums">
                            {money(job.price)}
                        </span>
                    ) : null}
                    {job.state ? (
                        <span className="inline-flex items-center gap-1 text-sm font-medium text-muted-foreground">
                            <MapPin className="h-3.5 w-3.5" aria-hidden="true" />
                            {job.state}
                        </span>
                    ) : null}
                    {when ? <span className="ml-auto text-xs text-muted-foreground">{when}</span> : null}
                </div>
            </div>
        </article>
    );
}

export function FilterPill({
    active,
    onClick,
    children,
}: {
    active: boolean;
    onClick: () => void;
    children: ReactNode;
}): ReactElement {
    return (
        <button
            type="button"
            onClick={onClick}
            aria-pressed={active}
            className={[
                'rounded-full border px-4 py-1.5 text-sm font-semibold transition-colors',
                'focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none',
                active
                    ? 'border-foreground bg-foreground text-background'
                    : 'border-border bg-card text-muted-foreground hover:text-foreground',
            ].join(' ')}
        >
            {children}
        </button>
    );
}

export function Notice({ title, body }: { title: string; body: string }): ReactElement {
    return (
        <div className="rounded-2xl border border-border bg-card px-6 py-14 text-center">
            <p className="text-lg font-semibold tracking-tight">{title}</p>
            <p className="mx-auto mt-2 max-w-md text-muted-foreground">{body}</p>
        </div>
    );
}

export function SkeletonGrid(): ReactElement {
    return (
        <div className="grid gap-6 sm:grid-cols-2">
            {['a', 'b', 'c', 'd'].map((key) => (
                <div key={key} className="overflow-hidden rounded-2xl border border-border bg-card">
                    <div className="aspect-[4/3] w-full animate-pulse bg-muted" />
                    <div className="space-y-3 p-5">
                        <div className="h-5 w-3/5 animate-pulse rounded bg-muted" />
                        <div className="h-4 w-4/5 animate-pulse rounded bg-muted" />
                        <div className="h-7 w-28 animate-pulse rounded bg-muted" />
                    </div>
                </div>
            ))}
        </div>
    );
}
