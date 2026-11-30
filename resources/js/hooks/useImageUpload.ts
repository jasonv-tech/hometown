import { useState, useCallback, useRef } from 'react';
import { normalizeImageForUpload, MAX_IMAGES } from '@/lib/image-utils';

export interface UseImageUploadOptions {
    maxImages?: number;
}

export interface UseImageUploadReturn {
    selectedImages: File[];
    isDragging: boolean;
    uploadError: string;
    handleImageSelect: (filesOrEvent: File[] | React.ChangeEvent<HTMLInputElement>) => Promise<void>;
    removeImage: (index: number) => void;
    clearImages: () => void;
    dragHandlers: {
        onDragOver: (e: React.DragEvent) => void;
        onDragLeave: (e: React.DragEvent) => void;
        onDrop: (e: React.DragEvent) => void;
    };
    fileInputRef: React.RefObject<HTMLInputElement>;
    openFilePicker: () => void;
    canAddMore: boolean;
}

/** Photos dragged over the box light it up; dropped ones are added, other files ignored. */
function useDropTarget(
    setIsDragging: (dragging: boolean) => void,
    processFiles: (files: File[]) => Promise<void>,
): UseImageUploadReturn['dragHandlers'] {
    const onDragOver = useCallback(
        (e: React.DragEvent) => {
            e.preventDefault();
            e.stopPropagation();
            setIsDragging(true);
        },
        [setIsDragging],
    );
    const onDragLeave = useCallback(
        (e: React.DragEvent) => {
            e.preventDefault();
            e.stopPropagation();
            setIsDragging(false);
        },
        [setIsDragging],
    );
    const onDrop = useCallback(
        (e: React.DragEvent) => {
            onDragLeave(e);
            const imageFiles = Array.from(e.dataTransfer.files).filter((f) => f.type.startsWith('image/'));
            if (imageFiles.length > 0) processFiles(imageFiles).catch(() => undefined);
        },
        [onDragLeave, processFiles],
    );
    return { onDragOver, onDragLeave, onDrop };
}

export function useImageUpload(options: UseImageUploadOptions = {}): UseImageUploadReturn {
    const { maxImages = MAX_IMAGES } = options;
    const [selectedImages, setSelectedImages] = useState<File[]>([]);
    const [isDragging, setIsDragging] = useState(false);
    const [uploadError, setUploadError] = useState('');
    const fileInputRef = useRef<HTMLInputElement>(null);

    const processFiles = useCallback(
        async (files: File[]) => {
            setUploadError('');
            const normalized = await Promise.all(files.map(normalizeImageForUpload));
            const validFiles = normalized.filter(Boolean) as File[];

            if (validFiles.length === 0) {
                setUploadError('Unsupported image format. Please use JPG, PNG, or WebP.');
                return;
            }

            if (validFiles.length < files.length) {
                setUploadError('Some images could not be processed and were skipped.');
            }

            setSelectedImages((prev) => {
                const remaining = maxImages - prev.length;
                if (remaining <= 0) return prev;
                return [...prev, ...validFiles.slice(0, remaining)];
            });
        },
        [maxImages],
    );

    const handleImageSelect = useCallback(
        async (filesOrEvent: File[] | React.ChangeEvent<HTMLInputElement>) => {
            let files: File[];
            if (Array.isArray(filesOrEvent)) {
                files = filesOrEvent;
            } else {
                files = Array.from(filesOrEvent.target.files ?? []);
                // Reset the input so the same file can be selected again
                if (fileInputRef.current) {
                    fileInputRef.current.value = '';
                }
            }
            if (files.length > 0) {
                await processFiles(files);
            }
        },
        [processFiles],
    );

    const removeImage = useCallback((index: number) => {
        setSelectedImages((prev) => prev.toSpliced(index, 1));
    }, []);

    const clearImages = useCallback(() => {
        setSelectedImages([]);
        setUploadError('');
    }, []);

    const dragHandlers = useDropTarget(setIsDragging, processFiles);

    const openFilePicker = useCallback(() => {
        fileInputRef.current?.click();
    }, []);

    return {
        selectedImages,
        isDragging,
        uploadError,
        handleImageSelect,
        removeImage,
        clearImages,
        dragHandlers,
        fileInputRef,
        openFilePicker,
        canAddMore: selectedImages.length < maxImages,
    };
}
