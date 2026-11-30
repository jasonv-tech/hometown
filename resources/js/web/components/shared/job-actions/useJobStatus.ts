import { useState } from 'react';
import { toast } from 'sonner';
import type { Confirm } from '@/components/ui/ConfirmDialog';
import { OFFLINE, postJob } from './jobRequests';
import { doneToast, hasNoSetPrice, questionFor, type ActionableJob, type JobFacts } from './jobRules';

export interface JobStatus {
    busy: boolean;
    /** finish: the price dialog was answered, with what was charged or nothing. */
    setStatus: (status: string, finish?: { price: number | null }) => Promise<void>;
}

/** Moves the job a step, asking first where it should; finishing an estimate asks what was charged instead. */
export function useJobStatus<T extends ActionableJob>(
    job: T,
    onChange: (job: T) => void,
    facts: JobFacts,
    ask: { confirm: Confirm['confirm']; openFinish: () => void },
): JobStatus {
    const [busy, setBusy] = useState(false);

    const setStatus = async (status: string, finish?: { price: number | null }): Promise<void> => {
        // With only an estimate, finishing asks what was charged, in its own dialog.
        if (status === 'completed' && !finish && hasNoSetPrice(job)) {
            ask.openFinish();
            return;
        }
        const question = questionFor(status, Boolean(finish), job, facts);
        if (question && !(await ask.confirm(question))) return;
        await send(status, finish?.price ?? null);
    };

    const send = async (status: string, price: number | null): Promise<void> => {
        setBusy(true);
        try {
            const reply = await postJob(job, 'status', price != null ? { status, price } : { status });
            if (!reply.appointment) {
                toast.error(reply.message ?? 'We couldn’t update this job. Try again.');
                return;
            }
            onChange({ ...job, ...reply.appointment });
            toast.success(doneToast(status, job));
        } catch {
            toast.error(OFFLINE);
        } finally {
            setBusy(false);
        }
    };

    return { busy, setStatus };
}

/** Saves what a finished job was charged; null when the server refused or could not be reached. */
export async function savePrice<T extends ActionableJob>(job: T, price: number): Promise<Partial<T> | null> {
    try {
        const reply = await postJob(job, 'price', { price });
        if (!reply.appointment) toast.error(reply.message ?? 'We couldn’t save the price. Try again.');
        return reply.appointment;
    } catch {
        toast.error(OFFLINE);
        return null;
    }
}
