import { useState, type ReactElement } from 'react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import { useConfirm } from '@/components/ui/ConfirmDialog';
import { FinalPriceDialog } from './job-actions/FinalPriceDialog';
import { CLOSED, factsOf, hasPrice, type ActionableJob, type JobFacts } from './job-actions/jobRules';
import { MoveJobDialog } from './job-actions/MoveJobDialog';
import { savePrice, useJobStatus, type JobStatus } from './job-actions/useJobStatus';

export type { ActionableJob } from './job-actions/jobRules';

interface Props<T extends ActionableJob> {
    job: T;
    onChange: (job: T) => void;
    /** Taller buttons where they are the page's main controls. */
    size?: 'default' | 'lg';
    /** Side by side in a list row, instead of stacked. */
    inline?: boolean;
    /**
     * In a list of jobs to close, which actions this copy shows: "close" is done or didn't happen, beside every other
     * row's; "later" is what a job from earlier today still allows, as a line under its time. All of them when unset.
     */
    part?: 'close' | 'later';
}

/** Finished without a price: the work done counts it once the pro gives it. */
function AddPrice<T extends ActionableJob>({
    job,
    onChange,
    height,
}: {
    job: T;
    onChange: (job: T) => void;
    height: string;
}): ReactElement {
    const [open, setOpen] = useState(false);
    return (
        <div className="space-y-2">
            <Button
                variant="outline"
                className={height}
                onClick={() => {
                    setOpen(true);
                }}
            >
                Add what you charged
            </Button>
            <FinalPriceDialog
                job={job}
                open={open}
                onOpenChange={setOpen}
                title="What did you charge?"
                description="It counts in Work done and in Reports."
                submitLabel="Save price"
                cancelLabel="Cancel"
                onSubmit={async (price) => {
                    if (price === null) return;
                    const saved = await savePrice(job, price);
                    if (!saved) return;
                    onChange({ ...job, ...saved });
                    setOpen(false);
                    toast.success('Price saved');
                }}
            />
        </div>
    );
}

const LINK = 'min-h-8 font-medium text-foreground hover:underline disabled:opacity-50';

/** "Running late?" under a job from earlier today: what it still allows, as links. */
function LaterLine({
    facts,
    status,
    onMove,
}: {
    facts: JobFacts;
    status: JobStatus;
    onMove: () => void;
}): ReactElement {
    const { next, movable } = facts;
    return (
        <>
            <span>Running late?</span>
            {next && (
                <button
                    type="button"
                    className={LINK}
                    disabled={status.busy}
                    onClick={() => void status.setStatus(next.status)}
                >
                    {next.label}
                </button>
            )}
            {next && movable && <span aria-hidden>·</span>}
            {movable && (
                <button type="button" className={LINK} disabled={status.busy} onClick={onMove}>
                    {facts.moveLabel}
                </button>
            )}
        </>
    );
}

/** Its hour passed: done or didn't happen, and, still its day, the step forward or a new time. */
function PastDueButtons({ facts, status, height, full, onMove }: ButtonsProps & { full: boolean }): ReactElement {
    const { next, movable } = facts;
    return (
        <>
            <Button className={height} loading={status.busy} onClick={() => void status.setStatus('completed')}>
                It’s done
            </Button>
            <Button
                variant="outline"
                className={height}
                disabled={status.busy}
                onClick={() => void status.setStatus('cancelled')}
            >
                It didn’t happen
            </Button>
            {full && facts.runningLate && next && (
                <Button
                    variant="outline"
                    className={height}
                    disabled={status.busy}
                    onClick={() => void status.setStatus(next.status)}
                >
                    {next.label}
                </Button>
            )}
            {full && movable && (
                <Button variant="outline" className={height} disabled={status.busy} onClick={onMove}>
                    {facts.moveLabel}
                </Button>
            )}
        </>
    );
}

interface ButtonsProps {
    facts: JobFacts;
    status: JobStatus;
    height: string;
    onMove: () => void;
}

function OpenButtons({ facts, status, height, onMove }: ButtonsProps): ReactElement {
    const { next } = facts;
    return (
        <>
            {next && (
                <Button className={height} loading={status.busy} onClick={() => void status.setStatus(next.status)}>
                    {next.label}
                </Button>
            )}
            {facts.movable && (
                // Waiting for the pro, giving it a time is the step forward.
                <Button
                    variant={facts.waiting ? 'default' : 'outline'}
                    className={height}
                    disabled={status.busy}
                    onClick={onMove}
                >
                    {facts.moveLabel}
                </Button>
            )}
            <Button
                variant="outline"
                className={height}
                disabled={status.busy}
                onClick={() => void status.setStatus('cancelled')}
            >
                Cancel job
            </Button>
        </>
    );
}

function MainButtons({
    closeable,
    job,
    full,
    ...buttons
}: ButtonsProps & { closeable: boolean; job: ActionableJob; full: boolean }): ReactElement {
    if (closeable) {
        return (
            <Button
                className={buttons.height}
                loading={buttons.status.busy}
                onClick={() => void buttons.status.setStatus('completed')}
            >
                It was done
            </Button>
        );
    }
    return job.past_due ? <PastDueButtons {...buttons} full={full} /> : <OpenButtons {...buttons} />;
}

function heightOf(inline: boolean, size: 'default' | 'lg'): string {
    if (inline) return 'h-9';
    return size === 'lg' ? 'h-11 w-full' : 'h-10 w-full';
}

/** Which copy of the actions this is: the "it was done" of a job closed for being left open, the late links, or all. */
function variantOf(
    job: ActionableJob,
    facts: JobFacts,
    part: Props<ActionableJob>['part'],
): 'closeable' | 'late' | 'all' | null {
    if (job.status === 'cancelled' && job.can_still_close) return 'closeable';
    if (CLOSED.includes(job.status)) return null;
    if (part !== 'later') return 'all';
    return facts.runningLate && (facts.next || facts.movable) ? 'late' : null;
}

/**
 * What a pro can do with a job from the web: the next step, named; moving it; cancelling it. A request still waiting
 * for the pro is confirmed by the time they give it. More in docs/internal/audit/JobActions.tsx.md.
 */
export function JobActions<T extends ActionableJob>({
    job,
    onChange,
    size = 'default',
    inline = false,
    part,
}: Props<T>): ReactElement | null {
    const [moveOpen, setMoveOpen] = useState(false);
    const [finishOpen, setFinishOpen] = useState(false);
    const { confirm, ConfirmDialog } = useConfirm();
    const facts = factsOf(job);
    const status = useJobStatus(job, onChange, facts, {
        confirm,
        openFinish: () => {
            setFinishOpen(true);
        },
    });
    const height = heightOf(inline, size);
    const onMove = (): void => {
        setMoveOpen(true);
    };

    // Finished without a price: not in a list row.
    if (job.status === 'completed' && !inline && !hasPrice(job))
        return <AddPrice job={job} onChange={onChange} height={height} />;
    const variant = variantOf(job, facts, part);
    if (!variant) return null;

    const dialogs = (
        <>
            {ConfirmDialog}
            <FinalPriceDialog
                job={job}
                open={finishOpen}
                onOpenChange={setFinishOpen}
                title="Mark this job as done?"
                description={facts.doneDescription}
                optional
                submitLabel="Mark as done"
                cancelLabel="Not yet"
                onSubmit={async (price) => {
                    setFinishOpen(false);
                    await status.setStatus('completed', { price });
                }}
            />
            <MoveJobDialog
                job={job}
                open={moveOpen}
                onOpenChange={setMoveOpen}
                tells={facts.tells}
                onMoved={onChange}
            />
        </>
    );
    if (variant === 'late') {
        return (
            <div className="mt-1 flex flex-wrap items-center gap-x-1.5 text-xs text-muted-foreground">
                <LaterLine facts={facts} status={status} onMove={onMove} />
                {dialogs}
            </div>
        );
    }
    return (
        <div className={inline ? 'flex flex-wrap items-center gap-2' : 'space-y-2'}>
            <MainButtons
                closeable={variant === 'closeable'}
                job={job}
                facts={facts}
                status={status}
                height={height}
                full={part !== 'close'}
                onMove={onMove}
            />
            {dialogs}
        </div>
    );
}
