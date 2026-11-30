import { router } from '@inertiajs/react';
import { toast } from 'sonner';
import type { Confirmer } from '@/admin/patterns/confirm-dialog';
import { approvalQuestion } from '@/admin/patterns/approval-question';
import type { QueueActions } from './columns';
import { approvalOf, type Pending } from './types';

type Action = 'approve' | 'reject' | 'remind';

function act(id: number, action: Action, fields: Record<string, string | number> = {}): void {
    router.post(`/dashboard/v2/pending-contractors/${String(id)}/${action}`, fields, {
        preserveScroll: true,
        // The server blocks approving an incomplete profile by redirecting back with a flash error, which Inertia
        // still treats as a successful visit, so a bare success toast said "Approved" while nothing changed. Read
        // the flash instead.
        onSuccess: (page) => {
            const flash = page.props['flash'] as { error?: string; success?: string; info?: string } | undefined;
            if (flash?.error) toast.error(flash.error);
            else if (flash?.success) toast.success(flash.success);
            // Remind returns `info`; reading only success and error announced "Rejected" for an email that was sent.
            else if (flash?.info) toast.info(flash.info);
            else toast.success(action === 'approve' ? 'Approved' : 'Rejected');
        },
    });
}

/** What the queue's buttons do. */
export function queueActions({ confirm, ask }: Pick<Confirmer, 'confirm' | 'ask'>): QueueActions {
    // Every approval asks first, and says what happens: whether their ID is in, what customers
    // can't see yet, and how many pros of their trade already cover the area. The server keeps the
    // same rule, so going ahead anyway is something the admin says, not something that slips through.
    const approve = async (c: Pending): Promise<void> => {
        const { options, flags } = approvalQuestion(approvalOf(c));
        if (await confirm(options)) act(c.id, 'approve', flags);
    };
    // The pro is emailed the reason, and stays hidden from customers until they apply again.
    const reject = async (c: Pending): Promise<void> => {
        const reason = await ask({
            title: `Reject ${c.first_name}?`,
            description:
                'They stay hidden from customers and get an email with the reason below, so they can fix it and apply again.',
            confirmLabel: 'Reject',
            reason: {
                label: 'What they need to fix',
                placeholder: 'The license photo is too blurry to read. Upload a clear one and apply again.',
            },
        });
        if (reason !== null) act(c.id, 'reject', { notes: reason });
    };
    return {
        remind: (c) => {
            act(c.id, 'remind');
        },
        reject: (c) => {
            void reject(c);
        },
        approve: (c) => {
            void approve(c);
        },
    };
}
