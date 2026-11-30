import type { ReactElement } from 'react';
import { useForm } from '@inertiajs/react';
import { toast } from 'sonner';
import { Button } from '@/admin/ui/button';
import { Textarea } from '@/admin/ui/textarea';

/** The reason a rejection is sent with: the pro reads it, so it has to say what to fix. */
export function RejectForm({
    url,
    placeholder,
    rows,
    onClose,
}: {
    url: string;
    placeholder: string;
    rows: number;
    onClose: () => void;
}): ReactElement {
    const reject = useForm({ reason: '' });
    const submitReject = (): void => {
        if (reject.data.reason.trim().length < 6) {
            toast.error('Reason needs at least 6 characters.');
            return;
        }
        reject.post(url, {
            preserveScroll: true,
            onSuccess: () => {
                toast.success('Rejection sent.');
                onClose();
            },
        });
    };
    return (
        <div className="mt-2 rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-2))] p-3">
            <Textarea
                value={reject.data.reason}
                onChange={(e) => {
                    reject.setData('reason', e.target.value);
                }}
                placeholder={placeholder}
                rows={rows}
            />
            <div className="mt-2 flex justify-end gap-2">
                <Button size="sm" variant="ghost" onClick={onClose}>
                    Cancel
                </Button>
                <Button size="sm" onClick={submitReject} disabled={reject.processing}>
                    Send rejection
                </Button>
            </div>
        </div>
    );
}
