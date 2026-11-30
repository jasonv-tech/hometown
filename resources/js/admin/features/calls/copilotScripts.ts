import { format, parseISO } from 'date-fns';
import type { CallSnapshot } from './callFields';

export interface Script {
    id: string;
    label: string;
    text: string;
}

export interface Objection {
    id: string;
    label: string;
    response: string;
}

/** What the copilot knows about the call: the store's summary and the size the quote gave the job. */
export interface CopilotSnapshot extends CallSnapshot {
    scope: { size: string; estimate_required: boolean } | null;
}

type IssueKind = 'leak' | 'clog' | 'electrical' | 'install' | 'broken' | 'hvac' | 'fixture';

const ISSUE_PATTERNS: [IssueKind, RegExp][] = [
    ['leak', /\b(leak|leaking|drip|dripping|flood|flooding|water damage|burst)\b/],
    ['clog', /\b(clog|clogged|backed up|blocked drain|slow drain|overflow)\b/],
    ['electrical', /\b(shock|sparks?|sparking|breaker|no power|outage|outlet|short|shorting)\b/],
    ['install', /\b(install|installation|mount|replace|new)\b/],
    ['broken', /\b(broken|not working|won't|wont|doesn't|doesnt work|dead)\b/],
    ['hvac', /\b(hvac|ac|a\/c|heat|heating|furnace|cooling|thermostat)\b/],
    ['fixture', /\b(faucet|sink|toilet|switch|outlet|fan|light|bulb)\b/],
];

function issueKind(description: string | null): IssueKind | null {
    if (!description) return null;
    const d = description.toLowerCase();
    return ISSUE_PATTERNS.find(([, pattern]) => pattern.test(d))?.[0] ?? null;
}

function formatSlot(iso: string | null): string | null {
    if (!iso) return null;
    try {
        return format(parseISO(iso), 'EEEE h:mm a');
    } catch {
        return iso;
    }
}

const isLargeJob = (s: CopilotSnapshot): boolean => s.scope?.estimate_required === true || s.scope?.size === 'large';

const OPENING: Script[] = [
    { id: 'greet', label: 'Greet', text: 'Thanks for calling Hometown Workforce. How can we help you today?' },
    {
        id: 'get-info',
        label: 'Get the basics',
        text: 'Of course. To find you the right pro, could I get your ZIP code and a quick description of the issue?',
    },
];

// Large-scope jobs: never quote a price on the phone. Book a free estimate.
function estimateScripts(zip: string, contractor: string | null, slot: string | null): Script[] {
    const out: Script[] = [
        {
            id: 'estimate-pitch',
            label: 'Pitch the estimate visit',
            text: `For a job this size, I'll book a free estimate visit. The pro comes out, scopes the work, and gives you a flat number before any work starts. No commitment until you approve it. Does that sound good?`,
        },
    ];
    if (slot) {
        out.push({
            id: 'estimate-slot',
            label: 'Propose estimate slot',
            text: contractor
                ? `I've got ${contractor} available ${slot} for the estimate visit in ${zip}. Want me to lock that in?`
                : `I can get a pro out ${slot} for the free estimate in ${zip}. Want me to lock that in?`,
        });
    }
    out.push({
        id: 'capture-contact',
        label: 'Capture contact after they agree',
        text: "Great. Let me get your name, email and address so the pro knows where to go. I'll email you the confirmation once it's booked.",
    });
    return out;
}

interface Offer {
    service: string;
    zip: string;
    contractor: string | null;
    slot: string | null;
    priceRange: string | null;
}

function offerText({ service, zip, contractor, slot, priceRange }: Offer): string {
    const withPro =
        contractor && slot ? `Okay, so I have ${contractor} available ${slot} for a ${service} call in ${zip}.` : null;
    if (priceRange) {
        return withPro
            ? `${withPro} The job usually runs ${priceRange}. Does that work for you?`
            : `Okay, for a ${service} call in ${zip}, the job usually runs ${priceRange}. I can read you the next 3 open slots. Which works best?`;
    }
    // No price data, don't invent a range.
    return withPro
        ? `${withPro} The pro will confirm the exact price when they get there. Does that work for you?`
        : `Okay, for a ${service} call in ${zip}, I can read you the next 3 open slots, and the pro will confirm pricing on arrival. Which works best?`;
}

function coverageScript(contractorsInZone: number | null, zip: string, service: string): Script | null {
    if (contractorsInZone === 0) {
        return {
            id: 'fallback',
            label: 'No pro in this ZIP',
            text: `We don't have a pro directly in ${zip} yet, but Hometown Workforce can cover this with a 4-business-day lead time. I'll lock the slot and email you the confirmation.`,
        };
    }
    if (contractorsInZone === null) return null;
    return {
        id: 'coverage',
        label: 'Mention coverage',
        text: `We have pros covering ${zip}. Let me find the best fit for ${service}.`,
    };
}

/** What the rep can read next, in order, for where the call is. */
export function buildScripts(s: CopilotSnapshot): Script[] {
    if (!s.zipcode && !s.service_type) return OPENING;
    const service = s.service_type ?? 'the service';
    const zip = s.zipcode ?? 'your area';
    const contractor = s.suggested_contractor_name;
    const slot = formatSlot(s.next_slot);
    if (isLargeJob(s)) return estimateScripts(zip, contractor, slot);

    const priceRange =
        s.price_low !== null && s.price_high !== null ? `$${String(s.price_low)} to $${String(s.price_high)}` : null;
    const coverage = coverageScript(s.contractors_in_zone, zip, service);
    return [
        {
            id: 'confirm-service',
            label: 'Offer times',
            text: offerText({ service, zip, contractor, slot, priceRange }),
        },
        ...(coverage ? [coverage] : []),
        {
            id: 'capture-contact',
            label: 'Capture contact after they agree',
            text: "Great. Let me get your name, email and street address so I can lock that in for you. I'll email you the confirmation once it's booked.",
        },
    ];
}

function tooExpensive(large: boolean, zip: string, priceLow: number | null): Objection {
    let response =
        'I hear you. Our pros charge fair local rates, and you see the price before any work starts. If budget is tight, I can put you on the schedule and you decide after the estimate.';
    if (large) {
        response = `Totally fair. That's why we don't quote this kind of job over the phone. The estimate visit is free and gives you the real number. You decide from there, no commitment.`;
    } else if (priceLow) {
        response = `I hear you. Pros in ${zip} usually start around $${String(priceLow)}. If budget is tight, I can put you on the schedule, and you decide after the on-site estimate with no commitment.`;
    }
    return { id: 'too-expensive', label: 'Too expensive', response };
}

const WHY_ESTIMATE: Objection = {
    id: 'why-estimate',
    label: 'Why the estimate visit?',
    response: `A job that size has a lot of variables, like materials, labor and permits. The estimate visit is the only way to give you an honest number. It's free, and the pro can usually start the same visit if you green-light it.`,
};

/**
 * The two most likely objections for this call, so the rep scans fast instead of picking through five. Price is
 * always first; a large job's second is why the estimate visit, else timing (leaks get same-day triage).
 */
export function buildObjections(s: CopilotSnapshot): Objection[] {
    const zip = s.zipcode ?? 'your area';
    const large = isLargeJob(s);
    const price = tooExpensive(large, zip, s.price_low);
    if (large) return [price, WHY_ESTIMATE];
    const service = s.service_type ?? 'the work';
    return [
        price,
        {
            id: 'timing',
            label: 'Need sooner',
            response:
                issueKind(s.description) === 'leak'
                    ? `We try to triage leaks the same day. Let me check who's free in ${zip} and see if we can get someone out to stop the bleeding.`
                    : `Sure. Let me check if anyone in ${zip} has a cancellation for ${service}. Meanwhile, I can hold the earliest opening so we don't lose it.`,
        },
    ];
}
