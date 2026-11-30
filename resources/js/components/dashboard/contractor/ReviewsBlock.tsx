import type { ReactElement } from 'react';
import { BentoTile } from '@/components/shared/bento';
import { Button } from '@/components/ui/button';
import { IconStar } from '@/components/icons';
import type { ReviewLite } from '../types';

interface Props {
    rating: number | null;
    total: number;
    recent: ReviewLite[];
}

/**
 * ReviewsBlock: with no reviews, how to get the first one and nothing else; with
 * reviews, the latest comment beside the average and the count.
 */
export function ReviewsBlock({ rating, total, recent }: Props): ReactElement {
    const isEmpty = total === 0;
    return (
        <BentoTile col={{ base: 12, xl: 4 }}>
            <p className="text-[13px] font-semibold tracking-tight text-foreground">Reviews</p>
            <div className="mt-2 flex items-start justify-between gap-4">
                <div className="min-w-0 flex-1">
                    {isEmpty ? <EmptyContent /> : <FilledContent latest={recent[0] ?? null} />}
                </div>
                {!isEmpty && <NumericBlock numeric={rating ?? 0} total={total} />}
            </div>
        </BentoTile>
    );
}

function EmptyContent() {
    return (
        <div className="flex items-start gap-3">
            <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-muted">
                <IconStar size={18} stroke={1.75} className="text-muted-foreground/60" />
            </div>
            <div>
                <p className="font-display text-sm font-semibold text-foreground">No reviews yet</p>
                <p className="mt-0.5 text-xs text-muted-foreground">
                    Ask a customer to rate a finished job. Ratings show on your public page.
                </p>
                <Button asChild size="sm" variant="outline" className="mt-2 h-9 text-xs">
                    <a href="/portal/contractor/reviews?request=1">Ask for a review</a>
                </Button>
            </div>
        </div>
    );
}

/** "Jane S.": the first name and the last one's initial, as reviews are signed on the public page. */
function signedAs(latest: ReviewLite): string | null {
    const first = latest.user?.first_name;
    if (!first) return null;
    const last = latest.user?.last_name?.trim();
    return `${first}${last ? ` ${last.charAt(0)}.` : ''}`;
}

/** "4 stars from Jane S.", ending in one full stop whether the name already has one or not. */
function starsLine(latest: ReviewLite, who: string | null): string {
    const line = `${String(latest.rating)} ${latest.rating === 1 ? 'star' : 'stars'}${who ? ` from ${who}` : ''}`;
    return line.endsWith('.') ? line : `${line}.`;
}

function LatestWords({ latest }: { latest: ReviewLite }): ReactElement {
    const who = signedAs(latest);
    if (!latest.comment) return <p className="mt-1 text-xs text-muted-foreground">{starsLine(latest, who)}</p>;
    return (
        <p className="mt-1 line-clamp-3 text-xs text-muted-foreground">
            “{latest.comment}”{who ? <span className="not-italic"> · {who}</span> : null}
        </p>
    );
}

function FilledContent({ latest }: { latest: ReviewLite | null }): ReactElement {
    return (
        <div>
            <p className="font-display text-sm font-semibold text-foreground">Latest review</p>
            {latest ? <LatestWords latest={latest} /> : <p className="mt-1 text-xs text-muted-foreground" />}
            <a
                href="/portal/contractor/reviews"
                className="mt-2 inline-flex min-h-8 items-center text-xs font-medium text-foreground hover:underline"
            >
                All reviews
            </a>
        </div>
    );
}

function NumericBlock({ numeric, total }: { numeric: number; total: number }): ReactElement {
    return (
        <div className="text-right">
            <p className="num-tabular font-display text-3xl font-semibold tracking-tight text-foreground sm:text-4xl">
                {numeric.toFixed(1)}
            </p>
            <p className="mt-0.5 text-[11px] text-muted-foreground">Average rating</p>
            <p className="num-tabular mt-2 font-display text-base font-semibold text-foreground">{total}</p>
            <p className="text-[11px] text-muted-foreground">Total reviews</p>
        </div>
    );
}
