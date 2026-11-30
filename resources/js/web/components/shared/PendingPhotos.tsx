import type { ReactElement } from 'react';
import { X } from 'lucide-react';
import { Thumb } from '@/components/chat/ImagePreviewBar';

/** The photos picked for the next message, each with a button that takes it back out. */
export function PendingPhotos({ files, onRemove }: { files: File[]; onRemove: (index: number) => void }): ReactElement {
    return (
        <div className="mb-2 flex gap-2 overflow-x-auto">
            {files.map((f, i) => (
                <div
                    key={`${f.name}-${String(f.lastModified)}-${String(f.size)}`}
                    className="relative h-14 w-14 shrink-0 overflow-hidden rounded-lg border border-border"
                >
                    <Thumb file={f} />
                    <button
                        type="button"
                        onClick={() => {
                            onRemove(i);
                        }}
                        className="absolute top-0.5 right-0.5 rounded-full bg-black/70 p-0.5 text-white"
                        aria-label="Remove image"
                    >
                        <X className="h-3 w-3" />
                    </button>
                </div>
            ))}
        </div>
    );
}
