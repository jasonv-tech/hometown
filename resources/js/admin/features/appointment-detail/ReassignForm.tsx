import type { ReactElement } from 'react';
import * as React from 'react';
import { router } from '@inertiajs/react';
import { toast } from 'sonner';
import { Button } from '@/admin/ui/button';
import { Select } from '@/admin/ui/select';
import { Textarea } from '@/admin/ui/textarea';
import type { AppointmentDetailProps, NoAccount } from './appointment';

export interface ReassignProps {
    appointmentId: number;
    currentId: number;
    companies: AppointmentDetailProps['assignable_companies'];
    noAccount: NoAccount | null;
    onClose: () => void;
}

/** Hands a booking still ahead to another pro, with a note for the history. */
export function ReassignForm({ appointmentId, currentId, companies, noAccount, onClose }: ReassignProps): ReactElement {
    const [assignTarget, setAssignTarget] = React.useState<number | null>(null);
    const [assignNote, setAssignNote] = React.useState('');
    const submit = (): void => {
        if (!assignTarget) {
            toast.error('Pick a contractor first.');
            return;
        }
        if (assignTarget === currentId) {
            toast.error('That is already the assigned contractor.');
            return;
        }
        router.post(
            `/dashboard/v2/appointments/${String(appointmentId)}/assign-contractor`,
            { company_id: assignTarget, note: assignNote || undefined },
            {
                preserveScroll: true,
                onSuccess: () => {
                    toast.success(
                        noAccount && noAccount.how !== 'text'
                            ? 'Reassigned. Both pros are told.'
                            : 'Reassigned. The customer and both pros are told.',
                    );
                    onClose();
                },
                onError: (errors) => {
                    toast.error(Object.values(errors)[0] ?? 'We couldn’t reassign it. Try again.');
                },
            },
        );
    };
    return (
        <div className="mt-2 space-y-2 border-t border-[hsl(var(--v2-border))] pt-2">
            <Select
                value={assignTarget ?? ''}
                onChange={(e) => {
                    setAssignTarget(e.target.value ? Number(e.target.value) : null);
                }}
                className="w-full"
            >
                <option value="">Pick a pro…</option>
                {companies
                    .filter((c) => c.id !== currentId)
                    .map((c) => (
                        <option key={c.id} value={c.id}>
                            {c.name}
                            {c.is_admin ? ' · Hometown fallback' : ''}
                            {c.service_area ? ` · ${c.service_area}` : ''}
                            {c.zipcode ? ` · ${c.zipcode}` : ''}
                        </option>
                    ))}
            </Select>
            <Textarea
                value={assignNote}
                onChange={(e) => {
                    setAssignNote(e.target.value);
                }}
                placeholder="Optional note (visible in history)…"
                rows={2}
                className="text-xs"
            />
            <div className="flex justify-end gap-2">
                <Button size="sm" variant="ghost" onClick={onClose}>
                    Cancel
                </Button>
                <Button size="sm" onClick={submit}>
                    Confirm reassign
                </Button>
            </div>
        </div>
    );
}
