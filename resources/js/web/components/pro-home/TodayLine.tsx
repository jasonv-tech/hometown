import { Fragment, type ReactElement, type ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import { formatAppointmentTime } from '@/lib/formatters';
import type { TodayFigures } from './homeData';

const n = (count: number): ReactElement => <span className="font-medium text-foreground">{count}</span>;
const jobs = (count: number): string => (count === 1 ? 'job' : 'jobs');

/** The first part names "job"; the ones after it share it: "1 job under way and 2 still ahead today". */
function partsOf({ ahead, underWay, toClose }: TodayFigures): { key: string; node: ReactNode }[] {
    const parts: { key: string; node: ReactNode }[] = [];
    if (underWay > 0) {
        parts.push({
            key: 'under-way',
            node: (
                <>
                    {n(underWay)} {jobs(underWay)} under way
                </>
            ),
        });
    }
    if (ahead > 0) {
        parts.push({
            key: 'ahead',
            node: (
                <>
                    {n(ahead)} {parts.length === 0 ? `${jobs(ahead)} ` : ''}still ahead today
                </>
            ),
        });
    }
    if (toClose > 0) parts.push({ key: 'to-close', node: <>{n(toClose)} from earlier today to close</> });
    return parts;
}

/** Only jobs to close: the one by its hour, or how many. */
function toCloseOnly(toClose: number, firstToCloseAt: string | null): ReactElement {
    if (toClose > 1) return <>{n(toClose)} of today’s jobs are waiting to be closed.</>;
    if (toClose === 1 && firstToCloseAt) {
        return (
            <>
                Your {formatAppointmentTime(firstToCloseAt, { hour: 'numeric', minute: '2-digit' })} job is waiting to
                be closed.
            </>
        );
    }
    return toClose === 1 ? <>Today’s job is waiting to be closed.</> : <>Nothing on the schedule today.</>;
}

/**
 * What is left of today, by one rule: under way, still ahead, and from earlier today to close, in
 * that order. With a job under way, the greeting said nothing of today's jobs waiting to be closed.
 */
export function TodayLine({ figures }: { figures: TodayFigures }): ReactElement {
    if (figures.ahead === 0 && figures.underWay === 0) return toCloseOnly(figures.toClose, figures.firstToCloseAt);
    const parts = partsOf(figures);
    return (
        <>
            You have{' '}
            {parts.map((part, i) => (
                <Fragment key={part.key}>
                    {i > 0 ? (i === parts.length - 1 ? ' and ' : ', ') : null}
                    {part.node}
                </Fragment>
            ))}
            .
        </>
    );
}

const VERIFICATION_WORDS: Record<'unverified' | 'under_review' | 'rejected', string> = {
    under_review:
        'We’re reviewing your documents. Homie starts booking you with new customers once you’re verified, and we’ll email you.',
    rejected: 'We couldn’t verify your identity yet. Until you’re verified, Homie doesn’t book you with new customers.',
    unverified:
        'Homie books only verified pros. Upload your ID and our team verifies you; until then, customer invites, your network and referrals stay closed.',
};

/** Until the pro is verified, Homie does not book them with new customers. Said where they look first. */
export function VerificationNotice({
    status,
}: {
    status: 'unverified' | 'under_review' | 'rejected' | 'verified';
}): ReactElement {
    const reviewing = status === 'under_review';
    return (
        <div
            role="status"
            className="mb-4 flex flex-col gap-3 rounded-xl border border-border bg-muted px-4 py-3 text-sm text-foreground sm:flex-row sm:items-center sm:justify-between"
        >
            <p>{VERIFICATION_WORDS[status === 'verified' ? 'unverified' : status]}</p>
            {!reviewing ? (
                <Button asChild size="sm" className="h-9 shrink-0">
                    <a href="/portal/contractor/verification">Verify your identity</a>
                </Button>
            ) : null}
        </div>
    );
}
