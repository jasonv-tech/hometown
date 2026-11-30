import { useState } from 'react';
import { toast } from 'sonner';
import { postJson } from '@/web/components/account/requests';

/** A save that tells the customer how it went in a toast; true when the server took it. */
export function useToastSave(
    url: string,
    saved: string,
    failed: string,
): { saving: boolean; save: (body: unknown) => Promise<boolean> } {
    const [saving, setSaving] = useState(false);
    const save = async (body: unknown): Promise<boolean> => {
        setSaving(true);
        try {
            await postJson(url, body);
            toast.success(saved);
            return true;
        } catch (err) {
            toast.error(err instanceof Error ? err.message : failed);
            return false;
        } finally {
            setSaving(false);
        }
    };
    return { saving, save };
}
