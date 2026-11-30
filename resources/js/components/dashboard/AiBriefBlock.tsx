import type { ReactElement } from 'react';
import React from 'react';
import { BentoTile } from '@/components/shared/bento';
import { IconMessages, IconChevronDown, IconChevronUp } from '@/components/icons';
import Skeleton from '@/components/ui/Skeleton';

/** A quick action goes somewhere or does something; one that does neither is not an action. */
type Suggestion = { label: string; href: string } | { label: string; onClick: () => void };

interface Props {
    /** AI-generated one-paragraph summary; null while it loads. */
    summary: string | null;
    /** The quick actions under the summary, one row of up to three. */
    suggestions: Suggestion[];
}

/** Homie's summary of the pro's day, with the quick actions the page passes in. It folds away. */
export function AiBriefBlock({ summary, suggestions }: Props): ReactElement {
    const [collapsed, setCollapsed] = React.useState(false);
    return (
        <BentoTile col={{ base: 12 }}>
            <div className="flex items-start justify-between gap-2">
                <div className="flex items-center gap-2">
                    <IconMessages size={16} stroke={1.75} className="text-foreground" />
                    <p className="text-sm font-semibold text-foreground">Summary from Homie</p>
                    <span className="badge-soft" data-tone="accent">
                        BETA
                    </span>
                </div>
                <button
                    type="button"
                    onClick={() => {
                        setCollapsed((c) => !c);
                    }}
                    aria-label={collapsed ? 'Show the summary from Homie' : 'Hide the summary from Homie'}
                    aria-expanded={!collapsed}
                    className="-mt-1.5 -mr-1.5 flex size-8 items-center justify-center rounded-md text-muted-foreground transition-colors hover:bg-muted hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                >
                    {collapsed ? <IconChevronDown size={14} stroke={2} /> : <IconChevronUp size={14} stroke={2} />}
                </button>
            </div>
            {!collapsed && (
                <div className="mt-3 space-y-3">
                    <div className="flex items-start gap-3">
                        {summary === null ? (
                            <div className="flex-1 space-y-2 pt-1" role="status" aria-label="Loading the summary">
                                <Skeleton className="h-3 w-full" />
                                <Skeleton className="h-3 w-2/3" />
                            </div>
                        ) : (
                            <p className="text-sm leading-relaxed text-foreground">{summary}</p>
                        )}
                    </div>
                    <div className="flex flex-wrap gap-1.5">
                        {suggestions.map((s) => (
                            <SuggestionChip key={s.label} suggestion={s} />
                        ))}
                    </div>
                </div>
            )}
        </BentoTile>
    );
}

function SuggestionChip({ suggestion }: { suggestion: Suggestion }) {
    const className =
        'inline-flex h-8 items-center rounded-md border border-input bg-card px-3 text-xs font-medium text-foreground transition-colors hover:bg-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring';
    if ('onClick' in suggestion) {
        return (
            <button type="button" onClick={suggestion.onClick} className={className}>
                {suggestion.label}
            </button>
        );
    }
    return (
        <a href={suggestion.href} className={className}>
            {suggestion.label}
        </a>
    );
}
