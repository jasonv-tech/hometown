import { useEffect, useState, type Dispatch, type SetStateAction } from 'react';
import { csrfToken } from '@/lib/csrf';
import { readJsonOrNull } from '@/lib/json';
import type { LineItem } from './invoiceTypes';

interface NewClient {
    email: string;
    first_name: string;
    last_name: string;
    phone: string;
}

let lineKeys = 0;
export const blankLine = (): LineItem => ({ key: ++lineKeys, description: '', quantity: 1, unit_price: 0 });

/**
 * A job's "Create invoice" links here as /invoices?new=1&appointment=X&client_id=Y: the drawer opens with that
 * customer picked and the invoice tied to the job. The link's words come off the address once read.
 */
function fromLink(noCompany: boolean) {
    const params = new URLSearchParams(window.location.search);
    return {
        open: !noCompany && (params.get('new') === '1' || params.get('appointment') !== null),
        clientId: noCompany ? '' : (params.get('client_id') ?? ''),
        appointmentId: noCompany ? '' : (params.get('appointment') ?? ''),
    };
}

function useCleanLink(noCompany: boolean): void {
    useEffect(() => {
        if (noCompany) return;
        const params = new URLSearchParams(window.location.search);
        if (!params.get('new') && !params.get('appointment') && !params.get('client_id')) return;
        ['new', 'appointment', 'client_id'].forEach((key) => {
            params.delete(key);
        });
        const rest = params.toString();
        window.history.replaceState({}, '', window.location.pathname + (rest ? `?${rest}` : ''));
    }, [noCompany]);
}

type ClientMode = 'existing' | 'new';

type Set<T> = Dispatch<SetStateAction<T>>;

export interface NewInvoice {
    appointmentId: string;
    open: boolean;
    setOpen: Set<boolean>;
    clientMode: ClientMode;
    setClientMode: Set<ClientMode>;
    clientId: string;
    setClientId: Set<string>;
    newClient: NewClient;
    setNewClient: Set<NewClient>;
    dueAt: string;
    setDueAt: Set<string>;
    notes: string;
    setNotes: Set<string>;
    items: LineItem[];
    setItems: Set<LineItem[]>;
    canSubmit: boolean;
}

/** The new invoice's form: who it bills, when it is due, its lines and notes. */
export function useNewInvoice(noCompany: boolean): NewInvoice {
    const [link] = useState(() => fromLink(noCompany));
    useCleanLink(noCompany);
    const [open, setOpen] = useState(link.open);
    const [clientMode, setClientMode] = useState<ClientMode>('existing');
    const [clientId, setClientId] = useState(link.clientId);
    const [newClient, setNewClient] = useState<NewClient>({ email: '', first_name: '', last_name: '', phone: '' });
    const [dueAt, setDueAt] = useState('');
    const [notes, setNotes] = useState('');
    const [items, setItems] = useState<LineItem[]>(() => [blankLine()]);
    const canSubmit =
        items.some((it) => it.description.trim()) &&
        (clientMode === 'existing' ? Boolean(clientId) : /.+@.+\..+/.test(newClient.email));
    return {
        appointmentId: link.appointmentId,
        open,
        setOpen,
        clientMode,
        setClientMode,
        clientId,
        setClientId,
        newClient,
        setNewClient,
        dueAt,
        setDueAt,
        notes,
        setNotes,
        items,
        setItems,
        canSubmit,
    };
}

function payloadOf(f: NewInvoice): Record<string, unknown> {
    const payload: Record<string, unknown> = {
        due_at: f.dueAt || null,
        notes: f.notes || null,
        items: f.items
            .filter((it) => it.description.trim())
            .map(({ description, quantity, unit_price }) => ({ description, quantity, unit_price })),
    };
    if (f.appointmentId) payload['appointment_id'] = Number(f.appointmentId);
    if (f.clientMode === 'existing') return { ...payload, client_id: Number(f.clientId) };
    const c = f.newClient;
    return {
        ...payload,
        client_email: c.email.trim(),
        ...(c.first_name ? { client_first_name: c.first_name.trim() } : {}),
        ...(c.last_name ? { client_last_name: c.last_name.trim() } : {}),
        ...(c.phone ? { client_phone: c.phone.trim() } : {}),
    };
}

interface Created {
    success?: boolean;
    invoice?: { id: number };
    emailed_to?: string | null;
    errors?: Record<string, string[] | undefined>;
    message?: string;
}

/** The server's first validation message, its own sentence, or ours. */
function refusal(data: Created): string {
    const first = data.errors ? Object.values(data.errors)[0]?.[0] : undefined;
    return first ?? data.message ?? 'We couldn’t create the invoice. Try again.';
}

function hrefFor(invoiceId: number, data: Created, appointmentId: string): string {
    const next = new URLSearchParams({ created: '1' });
    if (data.emailed_to) next.set('emailed', '1');
    if (appointmentId) next.set('job', appointmentId);
    return `/portal/contractor/invoices/${String(invoiceId)}?${next.toString()}`;
}

export type CreateResult = { ok: true; href: string } | { ok: false; message: string };

/**
 * Issues the invoice and says where to go: the invoice's own page, where its PDF and Mark paid are. Made from a job,
 * its Back goes to that job. "emailed" is a flag, never the address: a URL ends up in logs and the history.
 */
export async function createInvoice(f: NewInvoice): Promise<CreateResult> {
    try {
        const res = await fetch('/portal/contractor/invoices', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(payloadOf(f)),
        });
        const data = (await readJsonOrNull<Created>(res)) ?? {};
        const invoice = res.ok && data.success ? data.invoice : undefined;
        return invoice
            ? { ok: true, href: hrefFor(invoice.id, data, f.appointmentId) }
            : { ok: false, message: refusal(data) };
    } catch {
        return { ok: false, message: 'We couldn’t reach the server. Check your connection and try again.' };
    }
}
