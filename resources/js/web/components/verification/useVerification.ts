import { useState } from 'react';
import { toast } from 'sonner';
import { useConfirm, type Confirm } from '@/components/ui/ConfirmDialog';
import { csrfToken } from '@/lib/csrf';
import { readJson, readJsonOrNull } from '@/lib/json';
import type { DocType, VerificationDocument, VerificationPage, VerificationStatus } from './verificationData';

const MAX_BYTES = 12 * 1024 * 1024;
const OFFLINE = 'We couldn’t reach the server. Check your connection and try again.';

function call(url: string, init: RequestInit): Promise<Response> {
    return fetch(url, {
        credentials: 'same-origin',
        headers: { 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' },
        ...init,
    });
}

async function refusal(res: Response, fallback: string): Promise<string> {
    return (await readJsonOrNull<{ message?: string }>(res))?.message ?? fallback;
}

export interface Verification {
    status: VerificationStatus;
    docs: VerificationDocument[];
    busyType: DocType | null;
    ConfirmDialog: Confirm['ConfirmDialog'];
    upload: (type: DocType, file: File) => Promise<void>;
    withdraw: (doc: VerificationDocument) => Promise<void>;
}

/** The pro's documents: an upload replaces the one of its kind and starts the review; a removal asks first. */
export function useVerification(initial: VerificationPage): Verification {
    const [status, setStatus] = useState(initial.status);
    const [docs, setDocs] = useState(initial.documents);
    const [busyType, setBusyType] = useState<DocType | null>(null);
    const { confirm, ConfirmDialog } = useConfirm();

    const upload = async (type: DocType, file: File): Promise<void> => {
        if (file.size > MAX_BYTES) {
            toast.error('File is larger than 12 MB.');
            return;
        }
        setBusyType(type);
        const form = new FormData();
        form.append('type', type);
        form.append('file', file);
        try {
            const res = await call('/portal/contractor/api/verification/upload', { method: 'POST', body: form });
            if (!res.ok) {
                toast.error(await refusal(res, 'Upload failed. Try again.'));
                return;
            }
            const { document } = await readJson<{ document: VerificationDocument }>(res);
            setDocs((prev) => [document, ...prev.filter((d) => d.type !== type)]);
            if (status === 'unverified') setStatus('under_review');
            toast.success('Document uploaded. Our team reviews it and emails you when it is done.');
        } catch {
            toast.error(OFFLINE);
        } finally {
            setBusyType(null);
        }
    };

    const withdraw = async (doc: VerificationDocument): Promise<void> => {
        const ok = await confirm({
            title: 'Remove this document?',
            description: 'You can upload a fresh one right after.',
            confirmLabel: 'Remove',
            variant: 'danger',
        });
        if (!ok) return;
        try {
            const res = await call(`/portal/contractor/api/verification/${String(doc.id)}`, { method: 'DELETE' });
            if (!res.ok) {
                toast.error(await refusal(res, 'We couldn’t remove the document. Try again.'));
                return;
            }
            setDocs((prev) => prev.filter((d) => d.id !== doc.id));
            toast.success('Removed.');
        } catch {
            toast.error(OFFLINE);
        }
    };

    return { status, docs, busyType, ConfirmDialog, upload, withdraw };
}
