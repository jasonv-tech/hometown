import type { ReactElement } from 'react';
import type { ChatAttachment } from '@/hooks/chat/types';

function Scanning(): ReactElement {
    return (
        <>
            <div className="animate-image-scan absolute inset-0" />
            <div
                className="absolute inset-0"
                style={{
                    background:
                        'linear-gradient(180deg, transparent 0%, rgba(59, 130, 246, 0.3) 50%, transparent 100%)',
                    animation: 'scanLines 1s ease-in-out infinite',
                    pointerEvents: 'none',
                }}
            />
            <div className="pointer-events-none absolute inset-0 flex items-center justify-center">
                <div className="flex items-center gap-1.5 rounded-full bg-info/90 px-2 py-1 text-xs font-medium text-white">
                    <div className="h-1.5 w-1.5 animate-pulse rounded-full bg-white" />
                    Analyzing...
                </div>
            </div>
        </>
    );
}

/** Up to four photos of a message; the fourth says how many more there are. Each opens the viewer. */
export default function MessageImageGrid({
    images,
    onImageClick,
    showAnalyzing,
}: {
    images: ChatAttachment[];
    onImageClick: (index: number) => void;
    showAnalyzing: boolean;
}): ReactElement | null {
    if (images.length === 0) return null;
    const remainingCount = Math.max(0, images.length - 4);

    return (
        <div
            className={`grid gap-1 ${images.length === 1 ? 'grid-cols-1' : 'grid-cols-2'} mb-2 max-w-xs overflow-hidden rounded-lg`}
        >
            {images.slice(0, 4).map((img, idx) => (
                <button
                    type="button"
                    key={img.id}
                    onClick={() => {
                        onImageClick(idx);
                    }}
                    aria-label={`Open ${img.original_name || 'photo'}`}
                    className="group relative aspect-square cursor-pointer overflow-hidden bg-muted"
                >
                    <img
                        src={img.thumbnail_url || img.url}
                        alt={img.original_name || 'Image'}
                        loading="lazy"
                        className={`h-full w-full object-cover ${showAnalyzing ? 'opacity-85' : ''}`}
                    />
                    {showAnalyzing && <Scanning />}
                    {idx === 3 && remainingCount > 0 && (
                        <div className="absolute inset-0 flex items-center justify-center bg-black/60">
                            <span className="text-xl font-bold text-white">+{remainingCount}</span>
                        </div>
                    )}
                </button>
            ))}
        </div>
    );
}
