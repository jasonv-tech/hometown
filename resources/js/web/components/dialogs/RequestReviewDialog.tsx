import { useEffect, useState, type ReactElement } from 'react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { formatAppointmentTime } from '@/lib/formatters';
import { csrfToken } from '@/lib/csrf';
import { readJson, readJsonOrNull } from '@/lib/json';

interface Props {
    open: boolean;
    onOpenChange: (open: boolean) => void;
}

interface Job {
    id: number;
    title: string | null;
    customer: string;
    scheduled_at: string | null;
    asked_recently: boolean;
}

/** The finished jobs whose customers can be asked; null while loading, 'failed' when they could not be read. */
function useRequestable(): [Job[] | null | 'failed', (update: (jobs: Job[]) => Job[]) => void] {
    const [jobs, setJobs] = useState<Job[] | null | 'failed'>(null);
    useEffect(() => {
        const abort = new AbortController();
        const load = async (): Promise<void> => {
            try {
                const res = await fetch('/portal/contractor/api/reviews/requestable', {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                    signal: abort.signal,
                });
                if (!res.ok) throw new Error(String(res.status));
                setJobs((await readJson<{ jobs: Job[] }>(res)).jobs);
            } catch {
                if (!abort.signal.aborted) setJobs('failed');
            }
        };
        void load();
        return () => {
            abort.abort();
        };
    }, []);
    return [
        jobs,
        (update) => {
            setJobs((prev) => (Array.isArray(prev) ? update(prev) : prev));
        },
    ];
}

/** Asks the job's customer to rate it; true when the ask went out. */
async function askFor(job: Job): Promise<boolean> {
    try {
        const res = await fetch('/portal/contractor/api/reviews/request', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken() },
            credentials: 'same-origin',
            body: JSON.stringify({ appointment_id: job.id }),
        });
        if (res.ok) return true;
        const data = await readJsonOrNull<{ message?: string }>(res);
        toast.error(data?.message || 'We couldn’t send it. Try again.');
    } catch {
        toast.error('We couldn’t send it. Try again.');
    }
    return false;
}

function JobRow({ job, sending, onAsk }: { job: Job; sending: boolean; onAsk: () => void }): ReactElement {
    let label = 'Ask';
    if (job.asked_recently) label = 'Asked';
    else if (sending) label = 'Sending…';
    return (
        <li className="flex items-center justify-between gap-3 px-3 py-2.5">
            <div className="min-w-0">
                <p className="truncate text-sm font-medium text-foreground">{job.customer}</p>
                <p className="truncate text-xs text-muted-foreground">
                    {job.title ?? 'Job'}
                    {job.scheduled_at
                        ? ` · ${formatAppointmentTime(job.scheduled_at, { month: 'short', day: 'numeric' })}`
                        : null}
                </p>
            </div>
            <Button
                size="sm"
                variant={job.asked_recently ? 'outline' : 'default'}
                className="h-9 shrink-0"
                disabled={job.asked_recently || sending}
                onClick={onAsk}
            >
                {label}
            </Button>
        </li>
    );
}

/** Loaded fresh each time the dialog opens: only the last opening fills it. */
function JobList(): ReactElement {
    const [jobs, update] = useRequestable();
    const [sending, setSending] = useState<number | null>(null);
    const ask = async (job: Job): Promise<void> => {
        setSending(job.id);
        if (await askFor(job)) {
            toast.success(`${job.customer} was asked to rate ${job.title ?? 'the job'}.`);
            update((list) => list.map((j) => (j.id === job.id ? { ...j, asked_recently: true } : j)));
        }
        setSending(null);
    };
    if (jobs === 'failed') {
        return (
            <p role="alert" className="text-sm text-muted-foreground">
                We couldn’t load your finished jobs. Close this and try again.
            </p>
        );
    }
    if (jobs === null) return <p className="text-sm text-muted-foreground">Loading your finished jobs…</p>;
    if (jobs.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">
                Nothing to ask about right now. A job shows here once it’s done, if its customer has an account and
                hasn’t rated it yet.
            </p>
        );
    }
    return (
        <ul className="max-h-80 divide-y divide-border overflow-y-auto rounded-lg border border-border">
            {jobs.map((job) => (
                <JobRow key={job.id} job={job} sending={sending === job.id} onAsk={() => void ask(job)} />
            ))}
        </ul>
    );
}

/**
 * Ask the customer of a finished job to rate it. Ratings come only from real jobs, so the pro picks the job rather
 * than typing an address.
 */
export function RequestReviewDialog({ open, onOpenChange }: Props): ReactElement {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-w-md">
                <DialogHeader>
                    <DialogTitle>Ask for a review</DialogTitle>
                    <DialogDescription>
                        Pick a finished job. We ask the customer to rate it, the way they chose to hear from us. You can
                        ask about the same job again after three days.
                    </DialogDescription>
                </DialogHeader>
                {open ? <JobList /> : null}
            </DialogContent>
        </Dialog>
    );
}
