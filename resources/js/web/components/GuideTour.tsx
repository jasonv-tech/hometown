import { useEffect, type ReactElement } from 'react';
import { Star } from 'lucide-react';

function TourProgress({ index, total }: { index: number; total: number }): ReactElement {
    const progressPct = total ? Math.round(((index + 1) / total) * 100) : 0;
    return (
        <div className="mt-5">
            <div className="mb-2 flex items-center justify-between">
                <p className="text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                    Step {index + 1} of {total}
                </p>
                <p className="text-xs font-semibold text-foreground">{progressPct}%</p>
            </div>
            <div className="h-2 overflow-hidden rounded-full border border-border bg-muted">
                <div className="h-full bg-primary" style={{ width: `${String(progressPct)}%` }} />
            </div>
        </div>
    );
}

function TourButtons({
    index,
    total,
    onPrev,
    onNext,
}: {
    index: number;
    total: number;
    onPrev: () => void;
    onNext: () => void;
}): ReactElement {
    return (
        <div className="flex items-center justify-between gap-3 px-6 pb-6">
            <button
                type="button"
                onClick={onPrev}
                disabled={index === 0}
                className="rounded-xl border border-border bg-card px-4 py-2.5 text-sm font-semibold text-foreground hover:bg-muted disabled:opacity-50 disabled:hover:bg-card"
            >
                Back
            </button>
            <button
                type="button"
                onClick={onNext}
                className="rounded-xl bg-primary px-5 py-2.5 text-sm font-semibold text-primary-foreground transition-colors hover:bg-[#D3AA2C]"
            >
                {index + 1 >= total ? 'Finish' : 'Next'}
            </button>
        </div>
    );
}

/** The guided tour over the guide: arrows step through it, Escape closes it. */
export function TourModal({
    steps,
    index,
    onPrev,
    onNext,
    onClose,
}: {
    steps: { id: string; title: string; body: string; targetId: string }[];
    index: number;
    onPrev: () => void;
    onNext: () => void;
    onClose: () => void;
}): ReactElement | null {
    const step = steps[index];
    const total = steps.length;

    useEffect(() => {
        const onKeyDown = (e: KeyboardEvent) => {
            if (e.key === 'Escape') onClose();
            if (e.key === 'ArrowRight') onNext();
            if (e.key === 'ArrowLeft') onPrev();
        };
        window.addEventListener('keydown', onKeyDown);
        return () => {
            window.removeEventListener('keydown', onKeyDown);
        };
    }, [onClose, onNext, onPrev]);

    if (!step) return null;

    return (
        <div className="fixed inset-0 z-[100]">
            <button
                type="button"
                tabIndex={-1}
                aria-label="Close the tour"
                className="absolute inset-0 bg-background"
                onClick={onClose}
            />
            <div className="absolute top-1/2 left-1/2 w-[min(720px,92vw)] -translate-x-1/2 -translate-y-1/2">
                <div className="overflow-hidden rounded-xl border border-border bg-card shadow-lg">
                    <div className="p-6">
                        <div className="flex items-start justify-between gap-4">
                            <div>
                                <div className="inline-flex items-center gap-2 rounded-full border border-foreground/25 bg-muted px-3 py-1.5 text-foreground">
                                    <Star className="h-4 w-4" />
                                    <span className="text-xs font-semibold tracking-wider uppercase">Guided tour</span>
                                </div>
                                <h3 className="mt-3 text-2xl font-semibold text-foreground">{step.title}</h3>
                                <p className="mt-2 font-medium text-muted-foreground">{step.body}</p>
                            </div>
                            <button
                                type="button"
                                onClick={onClose}
                                className="rounded-lg border border-border bg-card px-3 py-2 text-sm font-semibold text-foreground hover:bg-muted"
                            >
                                Close
                            </button>
                        </div>

                        <TourProgress index={index} total={total} />
                    </div>

                    <TourButtons index={index} total={total} onPrev={onPrev} onNext={onNext} />
                </div>
                <p className="mt-3 text-center text-xs text-muted-foreground">
                    Tip: Use left/right keys to navigate, Esc to close.
                </p>
            </div>
        </div>
    );
}

// InfoCard (small cards used in overview, gamification, support grids)
