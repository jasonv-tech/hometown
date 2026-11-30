import { useState } from 'react';
import { postJson } from './requests';

export interface Save {
    saving: boolean;
    error: string | null;
    savedAt: number | null;
    /** Posts the body; true when the server took it. */
    save: (body: unknown) => Promise<boolean>;
}

/** One form's save: busy while it goes, the server's message when it fails, the time when it worked. */
export function useSave(url: string, failMessage: string): Save {
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [savedAt, setSavedAt] = useState<number | null>(null);

    const save = async (body: unknown): Promise<boolean> => {
        setSaving(true);
        setError(null);
        setSavedAt(null);
        try {
            await postJson(url, body);
            setSavedAt(Date.now());
            return true;
        } catch (err: unknown) {
            setError(err instanceof Error ? err.message : failMessage);
            return false;
        } finally {
            setSaving(false);
        }
    };

    return { saving, error, savedAt, save };
}
