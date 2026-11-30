import { useEffect, useRef, useState, type ReactElement, type ReactNode } from 'react';

/**
 * Photos dropped anywhere on the conversation go into the message; other files are ignored. The listeners are the
 * DOM's own: dropping is a mouse gesture with no keyboard twin, and the input's attach button is the accessible way.
 */
export default function DropZone({
    onDrop,
    children,
    disabled = false,
    className = '',
}: {
    onDrop: (files: File[]) => void;
    children?: ReactNode;
    disabled?: boolean;
    className?: string;
}): ReactElement {
    const zoneRef = useRef<HTMLDivElement>(null);
    const [isDragging, setIsDragging] = useState(false);

    useEffect(() => {
        const zone = zoneRef.current;
        if (!zone) return;
        const over = (e: DragEvent): void => {
            e.preventDefault();
            if (!disabled) setIsDragging(true);
        };
        const leave = (e: DragEvent): void => {
            e.preventDefault();
            setIsDragging(false);
        };
        const drop = (e: DragEvent): void => {
            leave(e);
            const files = Array.from(e.dataTransfer?.files ?? []).filter((file) => file.type.startsWith('image/'));
            if (!disabled && files.length > 0) onDrop(files);
        };
        zone.addEventListener('dragover', over);
        zone.addEventListener('dragleave', leave);
        zone.addEventListener('drop', drop);
        return () => {
            zone.removeEventListener('dragover', over);
            zone.removeEventListener('dragleave', leave);
            zone.removeEventListener('drop', drop);
        };
    }, [disabled, onDrop]);

    return (
        <div
            ref={zoneRef}
            className={`relative flex flex-1 flex-col transition-all ${
                isDragging ? 'ring-2 ring-ring ring-offset-2' : ''
            } ${className}`}
        >
            {children}

            {isDragging && (
                <div className="pointer-events-none absolute inset-0 z-10 flex items-center justify-center rounded-lg bg-muted">
                    <div className="rounded-lg bg-background/90 px-6 py-3 shadow-lg">
                        <p className="font-medium text-foreground">Drop images here</p>
                    </div>
                </div>
            )}
        </div>
    );
}
