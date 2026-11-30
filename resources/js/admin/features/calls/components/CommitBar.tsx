import type { ReactElement } from 'react';
import * as React from 'react';
import { useMutation } from '@tanstack/react-query';
import { CheckCircle2, Save, Send } from 'lucide-react';
import { toast } from 'sonner';
import { router } from '@inertiajs/react';
import { Button } from '@/admin/ui/button';
import { serverMessage } from '@/admin/lib/api-client';
import { callsApi } from '@/admin/features/calls/api';
import { commitPayload, draftPayload } from '@/admin/features/calls/payloads';
import { useCallStore } from '@/admin/features/calls/store';

/** Books the call and opens the new appointment. */
function useCommit() {
    return useMutation({
        mutationFn: () => callsApi.commit(commitPayload(useCallStore.getState())),
        onSuccess: ({ appointment }) => {
            toast.success(`Appointment #${String(appointment.id)} booked`);
            useCallStore.getState().setStatus('committed');
            router.visit(`/dashboard/v2/appointments/${String(appointment.id)}`, { preserveState: false });
        },
        onError: (err: unknown) => {
            toast.error(serverMessage(err, 'We couldn’t book it. Try again.'));
            useCallStore.getState().setStatus('ready');
        },
    });
}

/** Saves the call as a draft: a new one the first time, the same one after. */
function useSaveDraft() {
    return useMutation({
        mutationFn: async () => {
            const state = useCallStore.getState();
            const data = draftPayload(state);
            if (state.draftId) {
                await callsApi.updateDraft(state.draftId, data);
                return state.draftId;
            }
            return (await callsApi.saveDraft(data)).id;
        },
        onSuccess: (id) => {
            const { setDraftId, markClean } = useCallStore.getState();
            setDraftId(id);
            markClean();
            toast.success('Draft saved');
        },
        onError: () => {
            toast.error('We couldn’t save the draft. Try again.');
        },
    });
}

/** ⌘↩ books once the call is ready, ⌘S saves the draft. */
function useShortcuts(book: (() => void) | null, save: (() => void) | null): void {
    React.useEffect(() => {
        const handler = (e: KeyboardEvent) => {
            if (!e.metaKey && !e.ctrlKey) return;
            if (e.key === 'Enter' && book) {
                e.preventDefault();
                book();
            }
            if (e.key.toLowerCase() === 's') {
                e.preventDefault();
                save?.();
            }
        };
        window.addEventListener('keydown', handler);
        return () => {
            window.removeEventListener('keydown', handler);
        };
    }, [book, save]);
}

export function CommitBar(): ReactElement {
    const draftId = useCallStore((s) => s.draftId);
    const ready = useCallStore(
        (s) => s.phoneE164.length > 0 && s.selectedSlot !== null && s.contactName.trim().length > 0,
    );
    const commit = useCommit();
    const saveDraft = useSaveDraft();
    const { mutate: book } = commit;
    const { mutate: save } = saveDraft;
    useShortcuts(ready && !commit.isPending ? book : null, saveDraft.isPending ? null : save);

    return (
        // The Shell's footer: it stays at the bottom of the page, on a solid background.
        <div className="px-6 py-3">
            <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:gap-3">
                <div className="text-xs text-[hsl(var(--v2-fg-muted))] sm:flex-1">
                    {draftId ? `Draft #${String(draftId)} · autosave` : 'Draft will be created on first save'}
                </div>
                <Button
                    variant="outline"
                    className="w-full sm:w-auto"
                    loading={saveDraft.isPending}
                    onClick={() => {
                        save();
                    }}
                >
                    <Save className="size-4" /> Save draft
                    <kbd className="ml-1 hidden text-[10px] text-[hsl(var(--v2-fg-subtle))] sm:inline">⌘S</kbd>
                </Button>
                <Button
                    className="w-full sm:w-auto"
                    disabled={!ready}
                    loading={commit.isPending}
                    onClick={() => {
                        book();
                    }}
                >
                    {commit.isPending ? (
                        <>
                            <Send className="size-4" /> Booking…
                        </>
                    ) : (
                        <>
                            <CheckCircle2 className="size-4" /> Book now
                            <kbd className="ml-1 hidden text-[10px] opacity-75 sm:inline">⌘↩</kbd>
                        </>
                    )}
                </Button>
            </div>
        </div>
    );
}
