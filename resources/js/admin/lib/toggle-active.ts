import { router } from '@inertiajs/react';
import { toast } from 'sonner';
import type { Confirmer } from '@/admin/patterns/confirm-dialog';

/** What suspending or turning an account back on needs to know about the pro. */
export interface AccountHolder {
    id: number;
    first_name: string;
    is_active: boolean;
}

/** Suspending asks first; turning the account back on does not. */
export async function toggleActive(contractor: AccountHolder, confirm: Confirmer['confirm']): Promise<void> {
    if (contractor.is_active) {
        const ok = await confirm({
            title: `Suspend ${contractor.first_name}?`,
            description: 'They won’t be able to sign in or get new jobs until you turn their account back on.',
            confirmLabel: 'Suspend',
        });
        if (!ok) return;
    }
    router.post(
        `/dashboard/v2/contractors/${String(contractor.id)}/toggle-active`,
        {},
        {
            preserveScroll: true,
            onSuccess: () => toast.success(contractor.is_active ? 'Suspended' : 'Account back on'),
        },
    );
}
