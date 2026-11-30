import type { ReactElement } from 'react';
import { MessageCircle } from 'lucide-react';
import EmptyState from '@/components/ui/EmptyState';
import { formatRelativeTime } from '@/lib/formatters';
import { pressable } from '@/lib/pressable';
import { cn } from '@/lib/utils';
import { STATUS_COLORS, STATUS_FILTERS, STATUS_LABELS, type Ticket } from './ticketStatus';

export function StatusPill({ status }: { status: string }): ReactElement {
    return (
        <span className={`rounded-full border px-2 py-1 text-xs ${STATUS_COLORS[status] ?? ''}`}>
            {STATUS_LABELS[status] ?? status}
        </span>
    );
}

/** The same filter chips as the other lists. */
export function StatusFilters({ value, onChange }: { value: string; onChange: (value: string) => void }): ReactElement {
    return (
        <div role="group" aria-label="Filter tickets by status" className="flex flex-wrap gap-2">
            {STATUS_FILTERS.map((f) => (
                <button
                    key={f.value}
                    type="button"
                    aria-pressed={value === f.value}
                    onClick={() => {
                        onChange(f.value);
                    }}
                    className={cn(
                        'inline-flex items-center rounded-full px-3.5 py-1.5 text-sm font-medium transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none',
                        value === f.value
                            ? 'bg-primary text-primary-foreground shadow-sm'
                            : 'bg-muted/60 text-muted-foreground hover:bg-muted hover:text-foreground',
                    )}
                >
                    {f.label}
                </button>
            ))}
        </div>
    );
}

function TicketRow({ ticket, active, onOpen }: { ticket: Ticket; active: boolean; onOpen: () => void }): ReactElement {
    return (
        <div
            {...pressable(onOpen)}
            className={`block w-full cursor-pointer border-b border-border p-4 text-left transition-all hover:bg-muted/50 ${
                active ? 'border-l-2 border-l-portal-accent bg-portal-accent-soft' : ''
            }`}
        >
            <div className="mb-2 flex items-start justify-between">
                <span className="text-sm text-muted-foreground">#{ticket.id}</span>
                <StatusPill status={ticket.status} />
            </div>
            <h3 className="mb-1 line-clamp-1 font-medium">{ticket.subject}</h3>
            <p className="mb-2 line-clamp-2 text-sm text-muted-foreground">{ticket.message}</p>
            {/* The priority is the team's triage, not something the person chose. */}
            <p className="text-right text-xs text-muted-foreground">{formatRelativeTime(ticket.updated_at)}</p>
        </div>
    );
}

function NoneHere({ filtered }: { filtered: boolean }): ReactElement {
    return (
        <div className="p-4 sm:p-6">
            <EmptyState
                icon={<MessageCircle className="h-6 w-6" />}
                title={filtered ? 'No tickets with this status' : 'No tickets yet'}
                description={
                    filtered ? 'Pick another status to see the rest.' : 'Send the form and your ticket shows up here.'
                }
            />
        </div>
    );
}

export default function TicketList({
    tickets,
    loading,
    filtered,
    selectedId,
    onOpen,
}: {
    tickets: Ticket[];
    loading: boolean;
    filtered: boolean;
    selectedId: number | undefined;
    onOpen: (ticketId: number) => void;
}): ReactElement {
    return (
        <section aria-label="Tickets list" className="overflow-hidden rounded-xl border border-border bg-card">
            <div className="border-b border-border p-4">
                <h2 className="flex items-center gap-2 font-semibold">
                    <MessageCircle className="h-5 w-5" />
                    Your tickets
                </h2>
            </div>
            {loading && <div className="p-8 text-center text-muted-foreground">Loading…</div>}
            {!loading && tickets.length === 0 && <NoneHere filtered={filtered} />}
            {!loading && tickets.length > 0 && (
                <div className="max-h-[600px] overflow-y-auto">
                    {tickets.map((ticket) => (
                        <TicketRow
                            key={ticket.id}
                            ticket={ticket}
                            active={selectedId === ticket.id}
                            onOpen={() => {
                                onOpen(ticket.id);
                            }}
                        />
                    ))}
                </div>
            )}
        </section>
    );
}
