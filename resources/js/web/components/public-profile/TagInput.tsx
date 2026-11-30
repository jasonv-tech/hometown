import type { KeyboardEvent, ReactElement } from 'react';
import { useCallback, useRef, useState } from 'react';
import { X } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';

export function TagInput({
    tags,
    onChange,
    placeholder,
}: {
    tags: string[];
    onChange: (tags: string[]) => void;
    placeholder?: string;
}): ReactElement {
    const [value, setValue] = useState('');
    const inputRef = useRef<HTMLInputElement>(null);

    const addTag = useCallback(() => {
        const trimmed = value.trim();
        if (trimmed && !tags.includes(trimmed)) {
            onChange([...tags, trimmed]);
        }
        setValue('');
    }, [value, tags, onChange]);

    const handleKeyDown = useCallback(
        (e: KeyboardEvent<HTMLInputElement>) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                addTag();
            }
            if (e.key === 'Backspace' && !value && tags.length > 0) {
                onChange(tags.slice(0, -1));
            }
        },
        [addTag, value, tags, onChange],
    );

    const removeTag = useCallback(
        (idx: number) => {
            onChange(tags.toSpliced(idx, 1));
        },
        [tags, onChange],
    );

    return (
        <div
            className={cn(
                // Looks like every other field on the page: same fill, corners and focus ring.
                'flex min-h-9 flex-wrap gap-1.5 rounded-lg border border-input bg-transparent px-3 py-1.5 dark:bg-input/30',
                'focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/50',
            )}
            // A click on the box, between the tags, lands in the field; the keyboard reaches the field directly.
            role="presentation"
            onClick={() => inputRef.current?.focus()}
        >
            {tags.map((tag, i) => (
                <Badge key={tag} variant="secondary" className="gap-1 pr-1">
                    {tag}
                    <button
                        type="button"
                        aria-label={`Remove ${tag}`}
                        onClick={(e) => {
                            e.stopPropagation();
                            removeTag(i);
                        }}
                        className="ml-0.5 rounded-full p-0.5 hover:bg-destructive/20"
                    >
                        <X className="h-3 w-3" />
                    </button>
                </Badge>
            ))}
            <input
                ref={inputRef}
                type="text"
                value={value}
                onChange={(e) => {
                    setValue(e.target.value);
                }}
                onKeyDown={handleKeyDown}
                onBlur={addTag}
                placeholder={tags.length === 0 ? placeholder : ''}
                // 16 px on a phone like every other field, so iOS does not zoom in on focus.
                className="min-w-[100px] flex-1 bg-transparent text-base outline-none placeholder:text-muted-foreground md:text-sm"
            />
        </div>
    );
}
