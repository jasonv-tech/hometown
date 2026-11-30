import { csrfToken } from '@/lib/csrf';
import { readJsonOrNull } from '@/lib/json';
import type { ActionableJob } from './jobRules';

export interface JobReply<T extends ActionableJob> {
    /** The job as the server now has it; missing when it refused. */
    appointment: Partial<T> | null;
    /** The server's own sentence, when it gave one. */
    message: string | null;
}

/** One of the job's endpoints; throws only when the server cannot be reached. */
export async function postJob<T extends ActionableJob>(job: T, action: string, body: unknown): Promise<JobReply<T>> {
    const res = await fetch(`/portal/contractor/projects/${String(job.id)}/${action}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify(body),
    });
    const data = await readJsonOrNull<{ appointment?: Partial<T>; message?: string }>(res);
    return { appointment: res.ok ? (data?.appointment ?? null) : null, message: data?.message ?? null };
}

export const OFFLINE = 'We couldn’t reach the server. Check your connection and try again.';
