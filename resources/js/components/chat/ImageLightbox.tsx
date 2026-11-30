import { useState, useEffect, useCallback, type MouseEvent, type ReactElement } from 'react';
import { X, ChevronLeft, ChevronRight, Download } from 'lucide-react';
import type { ChatAttachment } from '@/hooks/chat/types';

const ROUND_BUTTON = 'rounded-full bg-black/40 text-white transition-colors hover:bg-black/60';

/** Saves the photo under its own name; a failed download leaves the photo on screen. */
async function download(image: ChatAttachment): Promise<void> {
    const response = await fetch(image.url);
    const url = URL.createObjectURL(await response.blob());
    const a = document.createElement('a');
    a.href = url;
    a.download = image.original_name || 'image';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
}

/** Left and right step through the photos, Escape closes. */
function useArrowKeys(prev: () => void, next: () => void, onClose: () => void): void {
    useEffect(() => {
        const keys: Record<string, (() => void) | undefined> = { ArrowLeft: prev, ArrowRight: next, Escape: onClose };
        const handleKeyDown = (e: KeyboardEvent) => {
            keys[e.key]?.();
        };
        window.addEventListener('keydown', handleKeyDown);
        return () => {
            window.removeEventListener('keydown', handleKeyDown);
        };
    }, [next, prev, onClose]);
}

function Thumbnails({
    images,
    current,
    onPick,
}: {
    images: ChatAttachment[];
    current: number;
    onPick: (index: number) => void;
}): ReactElement {
    return (
        <div className="absolute right-0 bottom-0 left-0 flex justify-center gap-2 overflow-x-auto bg-gradient-to-t from-black/50 to-transparent p-4">
            {images.map((img, idx) => (
                <button
                    type="button"
                    key={img.id}
                    onClick={() => {
                        onPick(idx);
                    }}
                    aria-label={`Photo ${String(idx + 1)}`}
                    className={`h-12 w-12 flex-shrink-0 overflow-hidden rounded-lg border-2 transition-all ${
                        idx === current ? 'scale-110 border-white' : 'border-transparent opacity-60 hover:opacity-80'
                    }`}
                >
                    <img src={img.thumbnail_url || img.url} alt="" className="h-full w-full object-cover" />
                </button>
            ))}
        </div>
    );
}

function Step({ side, onStep }: { side: 'prev' | 'next'; onStep: () => void }): ReactElement {
    const Icon = side === 'prev' ? ChevronLeft : ChevronRight;
    return (
        <button
            type="button"
            onClick={(e: MouseEvent) => {
                e.stopPropagation();
                onStep();
            }}
            aria-label={side === 'prev' ? 'Previous photo' : 'Next photo'}
            className={`absolute top-1/2 ${side === 'prev' ? 'left-4' : 'right-4'} -translate-y-1/2 p-3 ${ROUND_BUTTON}`}
        >
            <Icon className="h-6 w-6" />
        </button>
    );
}

export default function ImageLightbox({
    images,
    initialIndex = 0,
    onClose,
}: {
    images: ChatAttachment[];
    initialIndex?: number;
    onClose: () => void;
}): ReactElement | null {
    const [currentIndex, setCurrentIndex] = useState(initialIndex);
    const [isZoomed, setIsZoomed] = useState(false);

    // A new photo starts unzoomed.
    const show = useCallback((index: number) => {
        setCurrentIndex(index);
        setIsZoomed(false);
    }, []);
    const hasNext = currentIndex < images.length - 1;
    const hasPrev = currentIndex > 0;
    const next = useCallback(() => {
        if (hasNext) show(currentIndex + 1);
    }, [hasNext, currentIndex, show]);
    const prev = useCallback(() => {
        if (hasPrev) show(currentIndex - 1);
    }, [hasPrev, currentIndex, show]);
    useArrowKeys(prev, next, onClose);

    const currentImage = images[currentIndex];
    if (!currentImage) return null;

    return (
        <div className="fixed inset-0 z-50 flex flex-col bg-black/95">
            <div className="absolute top-0 right-0 left-0 z-10 flex items-center justify-between bg-gradient-to-b from-black/50 to-transparent p-4">
                <span className="text-sm font-medium text-white">
                    {currentIndex + 1} / {images.length}
                </span>
                <div className="flex gap-2">
                    <button
                        type="button"
                        onClick={() => {
                            download(currentImage).catch(() => undefined);
                        }}
                        aria-label="Download photo"
                        className={`p-2 ${ROUND_BUTTON}`}
                    >
                        <Download className="h-5 w-5" />
                    </button>
                    <button type="button" onClick={onClose} aria-label="Close" className={`p-2 ${ROUND_BUTTON}`}>
                        <X className="h-5 w-5" />
                    </button>
                </div>
            </div>

            <div className="relative flex flex-1 items-center justify-center p-16">
                {/* A click anywhere around the photo closes it. */}
                <button
                    type="button"
                    onClick={onClose}
                    aria-label="Close"
                    tabIndex={-1}
                    className="absolute inset-0 cursor-pointer"
                />
                <button
                    type="button"
                    onClick={() => {
                        setIsZoomed(!isZoomed);
                    }}
                    aria-label={isZoomed ? 'Zoom out' : 'Zoom in'}
                    className="relative max-h-full max-w-full"
                >
                    <img
                        src={currentImage.url}
                        alt={currentImage.original_name || 'Image'}
                        className={`max-h-full max-w-full object-contain transition-transform duration-300 ${
                            isZoomed ? 'scale-150 cursor-zoom-out' : 'cursor-zoom-in'
                        }`}
                    />
                </button>
            </div>

            {hasPrev && <Step side="prev" onStep={prev} />}
            {hasNext && <Step side="next" onStep={next} />}
            {images.length > 1 && <Thumbnails images={images} current={currentIndex} onPick={show} />}
        </div>
    );
}
