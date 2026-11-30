import { X, Loader2 } from 'lucide-react';
import { useCallback, type ReactElement } from 'react';

/** The picked photo, drawn from memory; its address is let go once it has loaded. */
export function Thumb({ file }: { file: File }): ReactElement {
    const load = useCallback(
        (img: HTMLImageElement | null) => {
            if (!img) return;
            const url = URL.createObjectURL(file);
            img.onload = () => {
                URL.revokeObjectURL(url);
            };
            img.src = url;
        },
        [file],
    );
    return <img ref={load} alt={file.name} className="h-full w-full rounded-lg object-cover shadow-sm" />;
}

export default function ImagePreviewBar({
    images,
    onRemove,
    uploading = false,
    progress = 0,
    maxImages = 5,
}: {
    images: File[];
    onRemove: (index: number) => void;
    uploading?: boolean | undefined;
    progress?: number | undefined;
    maxImages?: number | undefined;
}): ReactElement | null {
    if (images.length === 0) return null;

    return (
        <div className="mb-2 flex items-center gap-2 rounded-lg border border-border/50 bg-muted/50 p-3">
            <div className="flex flex-1 gap-2 overflow-x-auto py-1">
                {images.map((img, idx) => (
                    <div
                        key={`${img.name}-${String(img.size)}-${String(img.lastModified)}`}
                        className="group relative h-14 w-14 flex-shrink-0"
                    >
                        <Thumb file={img} />
                        <button
                            type="button"
                            onClick={() => {
                                onRemove(idx);
                            }}
                            aria-label={`Remove ${img.name}`}
                            className="absolute -top-1 -right-1 flex h-5 w-5 items-center justify-center rounded-full bg-destructive text-destructive-foreground opacity-0 shadow-md transition-opacity group-hover:opacity-100"
                        >
                            <X className="h-3 w-3" />
                        </button>
                    </div>
                ))}

                {uploading ? (
                    <div className="flex flex-shrink-0 items-center gap-2 text-sm text-muted-foreground">
                        <Loader2 className="h-4 w-4 animate-spin" />
                        <span>{progress}%</span>
                    </div>
                ) : null}
            </div>

            <div className="text-xs whitespace-nowrap text-muted-foreground">
                {images.length}/{maxImages}
            </div>
        </div>
    );
}
