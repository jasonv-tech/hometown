import * as React from 'react';
import type { ConfirmOptions } from '@/admin/patterns/confirm-dialog';
import { MissingList } from '@/admin/patterns/missing-list';

/** What approving a pro needs, as the queue and the pages that approve read it from the server. */
export interface ApprovalState {
    first_name: string;
    /** What customer search needs from their profile and it does not have, in the team's words. */
    missing: string[];
    id_status: 'approved' | 'to_review' | 'rejected' | 'none';
    /** Where to open the ID they sent. */
    id_url?: string | null;
    /** Verified pros of their trade already covering their area. */
    trade_coverage: number;
    primary_specialty?: string | null;
    /** A complete profile and an ID in, worked out by the server by the rule it approves by. */
    ready: boolean;
}

interface Line {
    key: string;
    node: React.ReactNode;
}

/** The ID they sent, still to check before approving, with a way to open it. */
function idToCheck(idUrl: string | null | undefined): Line {
    return {
        key: 'id-to-check',
        node: (
            <>
                Check the ID they sent before approving
                {idUrl ? (
                    <>
                        {' '}
                        (
                        <a
                            href={idUrl}
                            target="_blank"
                            rel="noreferrer"
                            className="font-medium text-[hsl(var(--v2-fg))] underline-offset-4 hover:underline"
                        >
                            open it
                        </a>
                        )
                    </>
                ) : null}
                . Approving marks it checked.
            </>
        ),
    };
}

/** Each thing that happens to the pro if the team approves now, one line each. */
function linesFor(pro: ApprovalState, noId: boolean, incomplete: boolean): Line[] {
    const lines: Line[] = [];
    if (pro.id_status === 'to_review') lines.push(idToCheck(pro.id_url));
    if (noId) {
        lines.push({
            key: 'no-id',
            node: `${pro.id_status === 'rejected' ? 'Their ID was rejected, and they haven’t sent a new one.' : 'They haven’t sent an ID.'} Customers are told the pros they book are verified by our team.`,
        });
    }
    if (incomplete) {
        lines.push({
            key: 'incomplete',
            node: (
                <>
                    Customers can’t find them until they add their <MissingList items={pro.missing} sentence />. We’ll
                    email them the list.
                </>
            ),
        });
    }
    if (pro.trade_coverage >= 2) {
        lines.push({
            key: 'coverage',
            node: `${String(pro.trade_coverage)} verified ${pro.primary_specialty ? `${pro.primary_specialty} ` : ''}pros already cover this area. The site promises no more than 2 per trade.`,
        });
    }
    if (!noId && !incomplete) {
        lines.push({ key: 'ready', node: 'They can take bookings through Homie right away, and we’ll email them.' });
    }
    return lines;
}

/** One line as a sentence; more as a list. */
function Lines({ lines }: { lines: Line[] }): React.ReactElement {
    const [only] = lines;
    if (lines.length === 1 && only) return <p>{only.node}</p>;
    return (
        <ul className="list-disc space-y-1.5 pl-4">
            {lines.map((line) => (
                <li key={line.key}>{line.node}</li>
            ))}
        </ul>
    );
}

/**
 * The question to ask before approving, and what to send if the team goes
 * ahead: every line says what happens to the pro, so nothing is found out after.
 */
export function approvalQuestion(pro: ApprovalState): { options: ConfirmOptions; flags: Record<string, 1> } {
    const noId = pro.id_status === 'none' || pro.id_status === 'rejected';
    const incomplete = pro.missing.length > 0;
    const lines = linesFor(pro, noId, incomplete);
    const anyway = noId || incomplete;

    return {
        options: {
            title: anyway ? `Approve ${pro.first_name} anyway?` : `Approve ${pro.first_name}?`,
            description: <Lines lines={lines} />,
            confirmLabel: anyway ? 'Approve anyway' : 'Approve',
            variant: anyway || pro.trade_coverage >= 2 ? 'warning' : 'info',
        },
        flags: { ...(incomplete ? { force: 1 as const } : {}), ...(noId ? { without_id: 1 as const } : {}) },
    };
}

/** The ID column and the detail page read the same words. */
export const ID_LABEL: Record<
    ApprovalState['id_status'],
    { label: string; tone: 'success' | 'warning' | 'destructive' | 'neutral' }
> = {
    approved: { label: 'ID checked', tone: 'success' },
    to_review: { label: 'ID to check', tone: 'warning' },
    rejected: { label: 'ID rejected', tone: 'destructive' },
    none: { label: 'No ID', tone: 'neutral' },
};
