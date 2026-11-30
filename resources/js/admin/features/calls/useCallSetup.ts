import * as React from 'react';
import { toast } from 'sonner';
import { callsApi } from './api';
import type { CallDraft } from './callDraft';
import { autosavePayload } from './payloads';
import { useCallStore } from './store';

export interface ResumeDraft extends CallDraft {
    customer_user_id: number | null;
}

export interface CallStart {
    idempotency_key: string;
    preferred_company: { id: number; name: string } | null;
    prefill_phone: string | null;
    prefill_user_id: number | null;
    resume_draft: ResumeDraft | null;
}

/** Fills the full customer payload (name, email, phone, every saved address); on failure the rep searches by hand. */
function loadCustomer(userId: number): void {
    callsApi
        .lookupById(userId)
        .then((full) => {
            useCallStore.getState().setCustomer(full);
        })
        .catch(() => undefined);
}

/**
 * Starts the call. Resume hydrates every field from the pending draft and re-fetches its customer for fresh phone and
 * addresses, and wins over bare prefills. Otherwise ?phone= and the "Book a job" user seed the form. "Book a job" from
 * a contractor's page seeds the quote so their slots come first.
 */
export function useCallStart(start: CallStart): void {
    const { idempotency_key, preferred_company, prefill_phone, prefill_user_id, resume_draft } = start;
    React.useEffect(() => {
        const state = useCallStore.getState();
        state.init(idempotency_key);
        if (resume_draft) {
            state.hydrateFromDraft(resume_draft);
            if (resume_draft.customer_user_id) loadCustomer(resume_draft.customer_user_id);
        } else {
            if (prefill_phone) state.setPhone(prefill_phone);
            if (prefill_user_id) loadCustomer(prefill_user_id);
        }
        if (preferred_company) state.setPreferredCompany(preferred_company.id, preferred_company.name);
    }, [idempotency_key, prefill_phone, prefill_user_id, preferred_company, resume_draft]);
}

async function autosave(): Promise<void> {
    const state = useCallStore.getState();
    try {
        const data = autosavePayload(state);
        if (state.draftId) {
            await callsApi.updateDraft(state.draftId, data);
        } else {
            useCallStore.getState().setDraftId((await callsApi.saveDraft(data)).id);
        }
        useCallStore.getState().markClean();
    } catch {
        toast.warning('We couldn’t save the draft on its own. Save it (⌘S) before you close the page.');
    }
}

/**
 * Saves the draft 12s after the last change, once there is a phone or a zip. It subscribes to the store instead of
 * depending on `dirty`: with `dirty` in the deps, markClean() inside the timer re-armed a new timer before the old one
 * finished (React #185).
 */
export function useDraftAutosave(): void {
    React.useEffect(() => {
        let timer: ReturnType<typeof setTimeout> | null = null;
        const schedule = () => {
            const s = useCallStore.getState();
            if (!s.dirty || (!s.phoneE164 && !s.zipcode)) return;
            if (timer) clearTimeout(timer);
            timer = setTimeout(() => {
                void autosave();
            }, 12_000);
        };
        schedule();
        const unsubscribe = useCallStore.subscribe(schedule);
        return () => {
            if (timer) clearTimeout(timer);
            unsubscribe();
        };
    }, []);
}
