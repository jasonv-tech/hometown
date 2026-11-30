import type { CustomerAddress, CustomerLookup, Quote, Slot } from './types';

/** The contact fields a found account fills, keeping what the rep typed where the account has nothing. */
export function contactFrom(
    customer: CustomerLookup['customer'],
    current: { contactName: string; contactEmail: string },
): { contactName: string; contactEmail: string } {
    if (!customer) return current;
    return { contactName: `${customer.first_name} ${customer.last_name}`.trim(), contactEmail: customer.email };
}

/** The address fields an address fills, keeping the current ones where it has nothing. */
export function addressFrom(
    address: CustomerAddress | null,
    current: { street: string; city: string; state: string; zipcode: string },
): { street: string; city: string; state: string; zipcode: string } {
    if (!address) return current;
    return {
        street: address.line1 ?? current.street,
        city: address.city ?? current.city,
        state: address.state ?? current.state,
        zipcode: address.zipcode ?? current.zipcode,
    };
}

/** The account's default address, else its first, else none. */
export function preferredAddress(addresses: CustomerAddress[]): CustomerAddress | null {
    return addresses.find((a) => a.is_default) ?? addresses[0] ?? null;
}

interface SnapshotSource {
    phoneE164: string;
    customer: CustomerLookup['customer'];
    zipcode: string;
    serviceType: string;
    description: string;
    contactName: string;
    quote: Quote | null;
    selectedSlot: Slot | null;
}

export interface CallSnapshot {
    phone_e164: string | null;
    customer_user_id: number | null;
    customer_name: string | null;
    zipcode: string | null;
    service_type: string | null;
    description: string | null;
    contact_name: string | null;
    contractors_in_zone: number | null;
    suggested_contractor_name: string | null;
    next_slot: string | null;
    price_low: number | null;
    price_high: number | null;
}

type QuoteSummary = Pick<
    CallSnapshot,
    'contractors_in_zone' | 'suggested_contractor_name' | 'next_slot' | 'price_low' | 'price_high'
>;

function quoteSummary(quote: Quote | null, slot: Slot | null): QuoteSummary {
    if (!quote) {
        return {
            contractors_in_zone: null,
            suggested_contractor_name: null,
            next_slot: slot?.start ?? null,
            price_low: null,
            price_high: null,
        };
    }
    return {
        contractors_in_zone: quote.contractors_in_zone,
        suggested_contractor_name: quote.suggestions[0]?.name ?? null,
        next_slot: slot?.start ?? quote.slots[0]?.start ?? null,
        price_low: quote.price_range.low,
        price_high: quote.price_range.high,
    };
}

/** What the copilot is told about the call so far; an empty field is null. */
export function snapshotOf(s: SnapshotSource): CallSnapshot {
    const customer = s.customer;
    return {
        phone_e164: s.phoneE164 || null,
        customer_user_id: customer?.id ?? null,
        customer_name: customer ? `${customer.first_name} ${customer.last_name}`.trim() || null : null,
        zipcode: s.zipcode || null,
        service_type: s.serviceType || null,
        description: s.description || null,
        contact_name: s.contactName || null,
        ...quoteSummary(s.quote, s.selectedSlot),
    };
}
