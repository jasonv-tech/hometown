import React from 'react';
import { cn } from '@/lib/utils';
import { IconInbox } from '@/components/icons';

interface EmptyStateProps {
    title?: string | undefined;
    description?: string | undefined;
    icon?: React.ReactNode | undefined;
    /** Primary action, pass a Button or anchor; renders centered below copy. */
    action?: React.ReactNode | undefined;
    /** Optional secondary action row (rendered as a 2-up grid on sm+). */
    secondaryActions?: React.ReactNode | undefined;
    /** Optional tertiary text-link below all actions. */
    tertiaryLink?: { label: string; href: string } | undefined;
    className?: string | undefined;
    /** Inside a card that already draws a frame: no dashed box of its own. */
    bare?: boolean | undefined;
}

/** The actions under the copy, each row only when the page passes it. */
function Actions({
    action,
    secondaryActions,
    tertiaryLink,
}: Pick<EmptyStateProps, 'action' | 'secondaryActions' | 'tertiaryLink'>): React.ReactElement {
    return (
        <>
            {action == null ? null : <div className="w-full">{action}</div>}
            {secondaryActions == null ? null : (
                <div className="grid w-full grid-cols-1 gap-2 sm:grid-cols-2">{secondaryActions}</div>
            )}
            {tertiaryLink === undefined ? null : (
                <a href={tertiaryLink.href} className="text-xs font-medium text-foreground hover:underline">
                    {tertiaryLink.label}
                </a>
            )}
        </>
    );
}

/** A list or card with nothing in it yet: a quiet icon, what is missing, and the one action that fills it. */
const EmptyState: React.FC<EmptyStateProps> = ({
    title = 'Nothing here yet',
    description,
    icon,
    action,
    secondaryActions,
    tertiaryLink,
    className,
    bare = false,
}) => (
    <div
        className={cn(
            // Always the same width, whatever the text: two empty pages side by side line up.
            'mx-auto flex w-full max-w-md flex-col items-center gap-3 text-center',
            bare ? 'py-8' : 'rounded-2xl border border-dashed border-border/70 bg-card/50 p-6 sm:p-8',
            className,
        )}
    >
        <span
            className="flex h-11 w-11 items-center justify-center rounded-xl border border-border bg-muted text-muted-foreground"
            aria-hidden
        >
            {icon ?? <IconInbox size={22} stroke={1.75} />}
        </span>
        <div>
            {/* 16 px: never larger than the title of the card it sits in. */}
            <p className="font-display text-base font-semibold tracking-tight text-foreground">{title}</p>
            {description === undefined ? null : (
                <p className="mt-1 text-sm [text-wrap:balance] text-muted-foreground">{description}</p>
            )}
        </div>
        <Actions action={action} secondaryActions={secondaryActions} tertiaryLink={tertiaryLink} />
    </div>
);

export default EmptyState;
