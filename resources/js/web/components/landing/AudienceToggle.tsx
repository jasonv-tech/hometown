import type { ReactElement } from 'react';
import React from 'react';
import { cn } from '@/lib/utils';

export type Audience = 'contractor' | 'homeowner';

const AUDIENCE_LABELS: Record<Audience, string> = {
    contractor: 'For Service Pros',
    homeowner: 'For Homeowners',
};

/**
 * The pill switch between the two audiences. Extracted from HowItWorksPageV2, where it already existed, so the landing
 * hero and that page cannot drift into two different-looking controls that do the same thing. More in
 * docs/internal/audit/AudienceToggle.tsx.md.
 */
export function AudienceToggle({
    value,
    onChange,
    className,
    label = 'Choose who you are',
}: {
    value: Audience;
    onChange: (next: Audience) => void;
    className?: string;
    label?: string;
}): ReactElement {
    const options: Audience[] = ['contractor', 'homeowner'];

    const onKeyDown = (e: React.KeyboardEvent): void => {
        if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
        e.preventDefault();
        onChange(value === 'contractor' ? 'homeowner' : 'contractor');
    };

    return (
        <div
            role="radiogroup"
            aria-label={label}
            className={cn(
                'relative inline-grid grid-cols-2 rounded-full border border-border bg-card p-1 shadow-[var(--surface-highlight),0_8px_24px_-14px_rgb(9_9_11/0.25)]',
                className,
            )}
        >
            {/* The pill under the chosen side slides across instead of jumping. */}
            <span
                aria-hidden
                className={cn(
                    'absolute inset-y-1 left-1 w-[calc(50%-0.25rem)] rounded-full bg-primary shadow-[inset_0_1px_0_rgb(255_255_255/0.3)] transition-transform duration-500 ease-[cubic-bezier(0.16,1,0.3,1)]',
                    value === 'homeowner' && 'translate-x-full',
                )}
            />
            {options.map((a) => {
                const active = value === a;
                return (
                    <button
                        key={a}
                        type="button"
                        role="radio"
                        aria-checked={active}
                        // Only the selected option is in the tab order; arrow keys move
                        // within the group. That's the standard radio-group pattern, and
                        // it keeps the toggle from costing two tab stops.
                        tabIndex={active ? 0 : -1}
                        onClick={() => {
                            onChange(a);
                        }}
                        onKeyDown={onKeyDown}
                        className={cn(
                            'relative z-10 rounded-full px-5 py-2 text-sm font-semibold whitespace-nowrap transition-colors duration-300',
                            'focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none',
                            active ? 'text-primary-foreground' : 'text-muted-foreground hover:text-foreground',
                        )}
                    >
                        {AUDIENCE_LABELS[a]}
                    </button>
                );
            })}
        </div>
    );
}
