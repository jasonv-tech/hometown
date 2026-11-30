import type { useCallStore } from './store';
import type { Slot } from './types';

type State = ReturnType<typeof useCallStore.getState>;

/** An empty field goes to the server as null. */
const orNull = (value: string): string | null => value || null;

function addressOf(state: State) {
    return { street: state.street, city: state.city, state: state.state, zipcode: state.zipcode };
}

function slotOf(slot: Slot | null) {
    return {
        start: slot?.start,
        end: slot?.end,
        company_id: slot?.company_id,
        duration_minutes: slot?.duration_minutes ?? 60,
    };
}

/** What booking the call sends. */
export function commitPayload(state: State): Record<string, unknown> {
    const slot = state.selectedSlot;
    return {
        idempotency_key: state.idempotencyKey,
        draft_id: state.draftId,
        listing_id: slot?.listing_id ?? null,
        package_id: slot?.package_id ?? null,
        description: orNull(state.description),
        slot: slotOf(slot),
        customer: {
            user_id: state.customer?.id,
            phone_e164: state.phoneE164,
            name: state.contactName,
            email: orNull(state.contactEmail),
            address: addressOf(state),
        },
    };
}

function draftSlotFields(slot: Slot | null) {
    if (!slot) {
        return {
            suggested_listing_id: null,
            suggested_package_id: null,
            selected_slot_start: null,
            selected_slot_end: null,
        };
    }
    return {
        suggested_listing_id: slot.listing_id ?? null,
        suggested_package_id: slot.package_id ?? null,
        selected_slot_start: slot.start,
        selected_slot_end: slot.end,
    };
}

/** What saving the call as a draft sends. */
export function draftPayload(state: State): Record<string, unknown> {
    return {
        idempotency_key: state.idempotencyKey,
        customer_user_id: state.customer?.id ?? null,
        phone_e164: orNull(state.phoneE164),
        zipcode: orNull(state.zipcode),
        service_type: orNull(state.serviceType),
        description: orNull(state.description),
        suggested_contractor_id: state.selectedContractorId,
        ...draftSlotFields(state.selectedSlot),
        contact_name: orNull(state.contactName),
        contact_email: orNull(state.contactEmail),
        address_json: addressOf(state),
        snapshot: state.snapshot(),
    };
}

/** What the quiet autosave sends: the typed fields and the picked slot. */
export function autosavePayload(state: State): Record<string, unknown> {
    return {
        idempotency_key: state.idempotencyKey,
        customer_user_id: state.customer?.id ?? null,
        phone_e164: orNull(state.phoneE164),
        zipcode: orNull(state.zipcode),
        service_type: orNull(state.serviceType),
        description: orNull(state.description),
        selected_slot_start: state.selectedSlot?.start ?? null,
        selected_slot_end: state.selectedSlot?.end ?? null,
        contact_name: orNull(state.contactName),
        contact_email: orNull(state.contactEmail),
        snapshot: state.snapshot(),
    };
}
