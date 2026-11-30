import React, { useState } from 'react';
import { Loader2, Star } from 'lucide-react';
import { cn } from '@/lib/utils';
import { firstError, sendJson } from '@/components/security/usePasswordConfirm';
import type { PluginCard } from './store-types';

/** The stars an add-on holds, or "New" until enough pros rated it. */
export function RatingSummary({ rating, className }: { rating: PluginCard['rating']; className?: string }): React.ReactElement {
    if (rating === null) {
        return <span className={cn('rounded-full bg-muted px-2 py-0.5 text-[11px] font-semibold text-muted-foreground', className)}>New</span>;
    }
    return (
        <span
            className={cn('inline-flex items-center gap-1 text-sm font-semibold tabular-nums', className)}
            aria-label={`Rated ${String(rating.average)} out of 5 by ${String(rating.count)} pros`}
        >
            <Star className="h-4 w-4 fill-primary text-primary" aria-hidden="true" />
            {rating.average.toFixed(1)}
            <span className="font-normal text-muted-foreground">({rating.count})</span>
        </span>
    );
}

/** The score the server sends back after a rating, or null while too few pros rated. */
function scoreOf(value: unknown): PluginCard['rating'] {
    if (typeof value !== 'object' || value === null) return null;
    const { average, count } = value as Record<string, unknown>;
    return typeof average === 'number' && typeof count === 'number' ? { average, count } : null;
}

/** Five stars a pro taps to rate an add-on they use; tapping again changes their rating. */
export function RateIt({ card, onRated }: { card: PluginCard; onRated: (mine: number, rating: PluginCard['rating']) => void }): React.ReactElement {
    const [hover, setHover] = useState<number | null>(null);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [saved, setSaved] = useState(false);
    const shown = hover ?? card.my_rating ?? 0;

    const rate = async (stars: number): Promise<void> => {
        setBusy(true);
        setError(null);
        const result = await sendJson(`/portal/contractor/api/store/${card.slug}/rating`, 'PUT', { stars });
        setBusy(false);
        if (!result.ok) {
            setError(firstError(result.data));
            return;
        }
        onRated(stars, scoreOf(result.data['rating']));
        setSaved(true);
    };

    return (
        <div>
            <p className="text-sm font-semibold">{card.my_rating === null ? 'Rate this add-on' : 'Your rating'}</p>
            <div className="mt-2 flex items-center gap-1" role="radiogroup" aria-label="Your rating" onMouseLeave={() => { setHover(null); }}>
                {[1, 2, 3, 4, 5].map((stars) => (
                    <button
                        key={stars}
                        type="button"
                        role="radio"
                        aria-checked={card.my_rating === stars}
                        aria-label={`${String(stars)} star${stars === 1 ? '' : 's'}`}
                        disabled={busy}
                        onMouseEnter={() => { setHover(stars); }}
                        onFocus={() => { setHover(stars); }}
                        onBlur={() => { setHover(null); }}
                        onClick={() => { void rate(stars); }}
                        className="rounded-md p-1 transition-transform hover:scale-110 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:opacity-60"
                    >
                        <Star className={cn('h-7 w-7', stars <= shown ? 'fill-primary text-primary' : 'text-border')} aria-hidden="true" />
                    </button>
                ))}
                {busy ? <Loader2 className="ml-2 h-4 w-4 animate-spin text-muted-foreground" aria-hidden="true" /> : null}
            </div>
            <p className="mt-1 text-xs text-muted-foreground" aria-live="polite">
                {error ?? (saved ? 'Thanks. Your rating helps other pros choose.' : 'Only pros who use it can rate it.')}
            </p>
        </div>
    );
}
