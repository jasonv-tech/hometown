import type { ReactElement } from 'react';
import { REVIEW_SUMMARY } from '@/data/reviewsData';

export default function TrustBanner({ onClick }: { onClick: () => void }): ReactElement {
    return (
        <div className="sticky top-0 z-20 mb-2 px-2">
            <button
                type="button"
                onClick={onClick}
                className="group mx-auto flex w-full max-w-3xl items-center justify-center gap-2 rounded-xl border border-border bg-card px-3 py-2 text-foreground shadow-sm transition-all hover:bg-muted sm:gap-3 sm:py-2.5"
                aria-label="View Hometown Workforce reviews and credentials"
            >
                <span className="flex items-center gap-1.5 text-xs font-semibold">
                    <span className="inline-flex h-4 w-4 items-center justify-center rounded-full bg-emerald-500 text-xs text-white sm:h-5 sm:w-5">
                        &#10003;
                    </span>
                    Pros verified by our team
                </span>
                <span className="hidden text-xs text-muted-foreground sm:inline">&middot;</span>
                <span className="flex items-center gap-1 text-xs text-muted-foreground">
                    <span className="text-primary">&#9733;</span> {REVIEW_SUMMARY.rating.toFixed(1)} on Google
                </span>
                <span className="ml-auto text-xs font-semibold text-foreground group-hover:underline">
                    See Reviews &rarr;
                </span>
            </button>
        </div>
    );
}
