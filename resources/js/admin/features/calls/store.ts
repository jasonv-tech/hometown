import { create } from 'zustand';
import { draftFields, draftQuote, draftSlot, type CallDraft } from './callDraft';
import { addressFrom, contactFrom, preferredAddress, snapshotOf, type CallSnapshot } from './callFields';
import type { CustomerAddress, CustomerLookup, Quote, Slot } from './types';

type CallStatus = 'idle' | 'lookup' | 'quoting' | 'ready' | 'committing' | 'committed';

interface State {
    idempotencyKey: string;
    draftId: number | null;
    dirty: boolean;
    status: CallStatus;
    // True while the AI quote request is in flight OR the debounce is counting down before it fires. Lets the live
    // quote + copilot cards render a skeleton so the rep can tell "something is happening", otherwise a description
    // change looks frozen for ~2-4s.
    recomputing: boolean;
    // Set by hydrateFromDraft and cleared once the rep types into any quote-affecting field. While pristine the
    // draft is not re-quoted, so the rep lands on the saved slot and price at once.
    pristineFromDraft: boolean;

    phoneE164: string;
    customer: CustomerLookup['customer'];
    customerHistory: CustomerLookup['history'];
    customerAddresses: CustomerAddress[];
    selectedAddressId: number | null;

    zipcode: string;
    serviceType: string;
    description: string;
    preferredCompanyId: number | null;
    preferredCompanyName: string | null;

    quote: Quote | null;
    selectedSlot: Slot | null;
    selectedContractorId: number | null;

    contactName: string;
    contactEmail: string;
    street: string;
    city: string;
    state: string;
}

type ContactFields = Partial<Pick<State, 'contactName' | 'contactEmail' | 'street' | 'city' | 'state'>>;

interface Actions {
    init: (key: string, draftId?: number | null) => void;
    setPhone: (phone: string) => void;
    setCustomer: (c: CustomerLookup) => void;
    selectAddress: (id: number | null) => void;
    setZip: (zip: string) => void;
    setService: (type: string) => void;
    setDescription: (text: string) => void;
    setQuote: (q: Quote | null) => void;
    setSlot: (s: Slot | null) => void;
    setContractor: (id: number | null) => void;
    setContact: (partial: ContactFields) => void;
    setStatus: (status: CallStatus) => void;
    setRecomputing: (busy: boolean) => void;
    hydrateFromDraft: (draft: CallDraft) => void;
    setDraftId: (id: number | null) => void;
    setPreferredCompany: (id: number | null, name: string | null) => void;
    markClean: () => void;
    reset: () => void;
    snapshot: () => CallSnapshot;
}

const initialState: State = {
    idempotencyKey: '',
    draftId: null,
    dirty: false,
    status: 'idle',
    recomputing: false,
    pristineFromDraft: false,
    phoneE164: '',
    customer: null,
    customerHistory: null,
    customerAddresses: [],
    selectedAddressId: null,
    zipcode: '',
    serviceType: '',
    description: '',
    preferredCompanyId: null,
    preferredCompanyName: null,
    quote: null,
    selectedSlot: null,
    selectedContractorId: null,
    contactName: '',
    contactEmail: '',
    street: '',
    city: '',
    state: '',
};

// A new zip, service or address makes the quote, slot and pro the rep had picked stale.
const NO_QUOTE = { quote: null, selectedSlot: null, selectedContractorId: null };

type Set = (partial: Partial<State>) => void;
type Get = () => State;

/** The fields the rep types or picks, one setter each. */
function inputActions(set: Set, get: Get) {
    return {
        setPhone: (phone: string) => {
            set({ phoneE164: phone, dirty: true });
        },
        setZip: (zip: string) => {
            set({ zipcode: zip, dirty: true, pristineFromDraft: false, ...NO_QUOTE });
        },
        setService: (type: string) => {
            set({ serviceType: type, dirty: true, pristineFromDraft: false, ...NO_QUOTE });
        },
        setDescription: (text: string) => {
            set({ description: text, dirty: true, pristineFromDraft: false });
        },
        setSlot: (slot: Slot | null) => {
            set({ selectedSlot: slot, dirty: true });
        },
        setContractor: (id: number | null) => {
            set({ selectedContractorId: id, dirty: true });
        },
        setContact: (partial: ContactFields) => {
            set({ ...get(), ...partial, dirty: true });
        },
        setPreferredCompany: (id: number | null, name: string | null) => {
            set({ preferredCompanyId: id, preferredCompanyName: name, quote: null, selectedSlot: null });
        },
    };
}

/** Where the call stands: its quote, status and saved draft. */
function progressActions(set: Set) {
    return {
        setQuote: (q: Quote | null) => {
            set({ quote: q, status: q ? 'ready' : 'quoting' });
        },
        setStatus: (status: CallStatus) => {
            set({ status });
        },
        setRecomputing: (busy: boolean) => {
            set({ recomputing: busy });
        },
        setDraftId: (id: number | null) => {
            set({ draftId: id });
        },
        markClean: () => {
            set({ dirty: false });
        },
        reset: () => {
            set({ ...initialState });
        },
    };
}

export const useCallStore = create<State & Actions>((set, get) => ({
    ...initialState,
    ...inputActions(set, get),
    ...progressActions(set),
    init: (key, draftId = null) => {
        set({ ...initialState, idempotencyKey: key, draftId });
    },
    setCustomer: (lookup) => {
        const preferred = preferredAddress(lookup.addresses);
        const current = get();
        set({
            customer: lookup.customer,
            customerHistory: lookup.history,
            customerAddresses: lookup.addresses,
            selectedAddressId: preferred?.id ?? null,
            // Only overwrite phone if the rep hasn't typed one yet, they may have entered a different number the
            // customer is calling from.
            phoneE164: current.phoneE164 || (lookup.customer?.phone ?? ''),
            ...contactFrom(lookup.customer, current),
            ...addressFrom(preferred, current),
            dirty: true,
        });
    },
    selectAddress: (id) => {
        const addr = get().customerAddresses.find((a) => a.id === id);
        if (!addr) {
            set({ selectedAddressId: null });
            return;
        }
        const blank = { street: '', city: '', state: '', zipcode: get().zipcode };
        set({ selectedAddressId: id, ...addressFrom(addr, blank), ...NO_QUOTE, dirty: true });
    },
    hydrateFromDraft: (draft) => {
        const slot = draftSlot(draft);
        const quote = draftQuote(draft, slot);
        set({
            ...draftFields(draft),
            draftId: draft.id,
            idempotencyKey: draft.idempotency_key ?? get().idempotencyKey,
            selectedSlot: slot,
            selectedContractorId: draft.suggested_contractor_id ?? draft.listing?.company_id ?? null,
            quote,
            status: quote ? 'ready' : get().status,
            dirty: false,
            // Pristine only with a slot and price to show. A draft saved before the rep picked a slot has nothing to
            // restore, so the quote query fires and the rep picks up with fresh slots.
            pristineFromDraft: quote !== null,
        });
    },
    snapshot: () => snapshotOf(get()),
}));
