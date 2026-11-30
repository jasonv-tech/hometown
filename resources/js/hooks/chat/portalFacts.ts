import type { ChatMessage } from './types';

export type ConfirmedFacts = Record<string, { value: string }>;

interface ToolContext {
    address?: { address_line?: string };
    possible_tags?: unknown;
    ceiling_height?: unknown;
    materials_provided?: unknown;
    selected_option?: { company_name?: string };
    price?: unknown;
}

function lastSystemMessage(messages: ChatMessage[], matches: (m: ChatMessage) => boolean): ChatMessage | undefined {
    return messages.findLast((m) => m.role === 'system' && matches(m));
}

/** How many pros can take the job and the soonest one can come. */
export interface EarlyAvailability {
    contractor_count?: number;
    earliest_time?: string;
}

/** When the pros can come, as the last system note of the thread put it; null before there is one. */
export function earlyAvailabilityFrom(messages: ChatMessage[]): EarlyAvailability | null {
    const note = lastSystemMessage(messages, (m) => Boolean(m.metadata?.['early_availability']));

    return (note?.metadata?.['early_availability'] as EarlyAvailability | undefined) ?? null;
}

/** A fact as the customer reads it: text and numbers as they are, anything else as JSON. */
function shown(value: unknown): string {
    return typeof value === 'string' || typeof value === 'number' ? String(value) : JSON.stringify(value);
}

/** The job's facts: where, what, how high, and who brings the materials. */
function jobFacts(ctx: ToolContext): [string, string | undefined][] {
    const tags = Array.isArray(ctx.possible_tags) ? ctx.possible_tags.map(String) : [];
    const materials = typeof ctx.materials_provided === 'boolean' ? ctx.materials_provided : undefined;
    const brought = materials ? 'Yes' : 'No';

    return [
        ['address', ctx.address?.address_line || undefined],
        ['service_type', tags.length > 0 ? tags.join(', ') : undefined],
        ['ceiling_height', ctx.ceiling_height ? shown(ctx.ceiling_height) : undefined],
        ['materials_provided', materials === undefined ? undefined : brought],
    ];
}

/** Each fact the context names, under the key the confirmed-facts card shows it. */
function factEntries(ctx: ToolContext): [string, string | undefined][] {
    return [
        ...jobFacts(ctx),
        ['preferred_contractor', ctx.selected_option?.company_name || undefined],
        ['budget', ctx.price ? shown(ctx.price) : undefined],
    ];
}

/** What the customer already confirmed, read from the last context sync the assistant wrote into the thread. */
export function factsFrom(messages: ChatMessage[]): ConfirmedFacts {
    const sync = lastSystemMessage(messages, (m) => m.content.includes('SYSTEM EVENT: Context sync'));
    const ctx = sync?.metadata?.['tool_context'] as ToolContext | undefined;
    if (!ctx) return {};

    const facts: ConfirmedFacts = {};
    for (const [key, value] of factEntries(ctx)) {
        if (value !== undefined) facts[key] = { value };
    }

    return facts;
}

const FACT_LABELS: Record<string, string | undefined> = {
    address: 'address',
    service_type: 'service type',
    ceiling_height: 'ceiling height',
    materials_provided: 'materials',
    preferred_contractor: 'selected contractor',
    budget: 'budget',
};

/** The sentence that asks to change one confirmed fact. */
export function changeRequestFor(factType: string): string {
    return `I need to change my ${FACT_LABELS[factType] ?? factType.replace(/_/g, ' ')}`;
}
