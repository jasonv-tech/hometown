import React from 'react';
import { cn } from '@/lib/utils';

/** One choice out of a few, as a row of tabs 36 px tall: the height of every input and button in a filter bar. */
export function Segmented<T extends string>({
    options,
    value,
    onChange,
    label,
}: {
    options: readonly { value: T; label: string; disabled?: boolean }[];
    value: T | null;
    onChange: (value: T) => void;
    label: string;
}): React.ReactElement {
    return (
        <div
            role="tablist"
            aria-label={label}
            className="inline-flex h-9 rounded-lg border border-border bg-muted/40 p-0.5"
        >
            {options.map((option) => (
                <button
                    key={option.value}
                    type="button"
                    role="tab"
                    aria-selected={value === option.value}
                    disabled={option.disabled === true}
                    onClick={() => {
                        onChange(option.value);
                    }}
                    className={cn(
                        'rounded-md px-3 text-sm font-medium whitespace-nowrap transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50',
                        value === option.value
                            ? 'bg-background text-foreground shadow-sm'
                            : 'text-muted-foreground hover:text-foreground',
                    )}
                >
                    {option.label}
                </button>
            ))}
        </div>
    );
}
