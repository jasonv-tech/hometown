import type { ReactElement, TouchEvent } from 'react';
import { useCallback, useRef, useState } from 'react';
import { ChevronLeft, ChevronRight, Play } from 'lucide-react';
import { cn } from '@/lib/utils';

interface ControlsProps {
    photos: string[];
    current: number;
    onPrev: () => void;
    onNext: () => void;
    onPick: (index: number) => void;
}

/** Arrows and one dot per photo. */
function GalleryControls({ photos, current, onPrev, onNext, onPick }: ControlsProps): ReactElement {
    return (
        <>
            <button
                aria-label="Previous photo"
                onClick={onPrev}
                className="absolute top-1/2 left-2 flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-full bg-black/40 text-white transition-colors hover:bg-black/60"
            >
                <ChevronLeft className="h-4 w-4" />
            </button>
            <button
                aria-label="Next photo"
                onClick={onNext}
                className="absolute top-1/2 right-2 flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-full bg-black/40 text-white transition-colors hover:bg-black/60"
            >
                <ChevronRight className="h-4 w-4" />
            </button>
            <div className="absolute bottom-3 left-1/2 flex -translate-x-1/2 gap-1.5">
                {photos.map((src, i) => (
                    <button
                        key={src}
                        aria-label={`Show photo ${String(i + 1)}`}
                        onClick={() => {
                            onPick(i);
                        }}
                        className={cn(
                            'h-2 w-2 rounded-full transition-all',
                            i === current ? 'w-5 bg-white' : 'bg-white/50',
                        )}
                    />
                ))}
            </div>
        </>
    );
}

export function GalleryCarousel({ images }: { images: string[] }): ReactElement {
    const [idx, setIdx] = useState(0);
    const touchStartRef = useRef<number>(0);

    const placeholders =
        images.length > 0
            ? images
            : ['/images/placeholder-1.jpg', '/images/placeholder-2.jpg', '/images/placeholder-3.jpg'];

    const prev = useCallback(() => {
        setIdx((p) => (p > 0 ? p - 1 : placeholders.length - 1));
    }, [placeholders.length]);
    const next = useCallback(() => {
        setIdx((p) => (p < placeholders.length - 1 ? p + 1 : 0));
    }, [placeholders.length]);

    const handleTouchStart = useCallback((e: TouchEvent) => {
        touchStartRef.current = e.touches[0]?.clientX ?? 0;
    }, []);

    const handleTouchEnd = useCallback(
        (e: TouchEvent) => {
            const diff = touchStartRef.current - (e.changedTouches[0]?.clientX ?? touchStartRef.current);
            if (Math.abs(diff) > 50) {
                if (diff > 0) next();
                else prev();
            }
        },
        [next, prev],
    );

    return (
        <div className="relative overflow-hidden rounded-xl">
            <div
                className="flex transition-transform duration-300 ease-out"
                style={{ transform: `translateX(-${String(idx * 100)}%)` }}
                onTouchStart={handleTouchStart}
                onTouchEnd={handleTouchEnd}
            >
                {placeholders.map((src, i) => (
                    <div
                        key={src}
                        className="flex aspect-video w-full flex-shrink-0 items-center justify-center bg-muted"
                    >
                        {images.length > 0 ? (
                            <img
                                src={src}
                                alt={`Our work, ${String(i + 1)} of ${String(placeholders.length)}`}
                                className="h-full w-full object-cover"
                            />
                        ) : (
                            <div className="text-center text-muted-foreground">
                                <div className="mx-auto mb-2 flex h-12 w-12 items-center justify-center rounded-full bg-muted-foreground/10">
                                    <Play className="h-5 w-5" />
                                </div>
                                <p className="text-sm">Gallery Photo {i + 1}</p>
                            </div>
                        )}
                    </div>
                ))}
            </div>

            {placeholders.length > 1 ? (
                <GalleryControls photos={placeholders} current={idx} onPrev={prev} onNext={next} onPick={setIdx} />
            ) : null}
        </div>
    );
}
