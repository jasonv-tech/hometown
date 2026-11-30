import type { ReactElement } from 'react';
import { IconMessageCircleOff } from '@/components/icons';
import { isOnlyANumber } from '@/lib/phone';

/**
 * A customer who replied STOP to the pro's line gets no more texts, the job's reminders included, so the pro calls them
 * about it. The job page says so; a list marks the job. The number is the tappable line under the note, so the note
 * does not give it again. The icon is the texts that stopped: a crossed-out phone would say not to call.
 */
export function TextsOffNote({ name }: { name: string | null }): ReactElement {
    // Known only by the number: the number is the line to call, not the name too.
    const named = name && !isOnlyANumber(name) ? name : null;
    return (
        // Neutral, as the panel shows it: amber is "To close", and the two sat side by side.
        <p className="flex items-start gap-2 rounded-lg border border-border bg-muted/60 px-3 py-2 text-sm text-foreground">
            <IconMessageCircleOff size={16} className="mt-0.5 shrink-0" aria-hidden />
            <span>
                {named ?? 'This customer'} turned off texts, so they won’t hear about this job by text. Call them
                instead.
            </span>
        </p>
    );
}

export function TextsOffBadge(): ReactElement {
    return (
        // w-fit and self-start: a pill, even as the child of a column that stretches its children.
        <span className="inline-flex w-fit shrink-0 items-center gap-1 self-start rounded-full border border-border bg-muted px-2 py-0.5 text-[11px] font-medium text-foreground">
            <IconMessageCircleOff size={12} aria-hidden />
            Call, don’t text
        </span>
    );
}
