import { useRef, type ChangeEvent, type ReactElement } from 'react';
import { ImagePlus } from 'lucide-react';

export default function ImageAttachButton({
    onSelect,
    disabled = false,
    maxFiles = 5,
}: {
    onSelect: (files: File[]) => void;
    disabled?: boolean | undefined;
    maxFiles?: number | undefined;
}): ReactElement {
    const fileInputRef = useRef<HTMLInputElement>(null);

    const handleClick = (): void => {
        fileInputRef.current?.click();
    };

    const handleChange = (e: ChangeEvent<HTMLInputElement>): void => {
        const files = Array.from(e.target.files ?? []).slice(0, maxFiles);
        if (files.length > 0) {
            onSelect(files);
        }
        // Reset input
        e.target.value = '';
    };

    return (
        <>
            <button
                type="button"
                onClick={handleClick}
                disabled={disabled}
                className="rounded-lg p-2 text-muted-foreground transition-colors hover:bg-muted hover:text-foreground disabled:opacity-50"
                title="Attach images"
            >
                <ImagePlus className="h-5 w-5" />
            </button>
            <input
                ref={fileInputRef}
                type="file"
                accept="image/jpeg,image/png,image/gif,image/webp"
                multiple
                className="hidden"
                onChange={handleChange}
            />
        </>
    );
}
