import type { ReactElement } from 'react';
import { Calendar, Clock, Building2 } from 'lucide-react';
import { formatAppointmentTime, withThousands } from '@/lib/formatters';

interface TimeSlot {
    time_label: string;
    [key: string]: unknown;
}

/** A slot can arrive as a bare time; every button gets a label, or it is left out. */
function withLabel(slot: TimeSlot | string): TimeSlot | null {
    if (typeof slot === 'string') {
        const label = formatAppointmentTime(slot);
        return label ? { start: slot, time_label: label } : null;
    }
    if (slot.time_label) return slot;
    const label = typeof slot['start'] === 'string' ? formatAppointmentTime(slot['start']) : '';
    return label ? { ...slot, time_label: label } : null;
}

interface ProposedContractor {
    company_name?: string;
    packages?: { price_range?: string; price?: number | string }[];
}

interface Props {
    times: (TimeSlot | string)[];
    contractor?: ProposedContractor | null;
    onSelect: (slot: TimeSlot) => void;
    isLoading?: boolean;
}

/**
 * Inline time-slot picker that the AI drops into a conversation when it has enough context to propose concrete
 * appointment windows. Click → the parent chat sends a confirming message ("Yes, book the appointment for {label}").
 * Extracted from the legacy ChatPortalPage so both v1 and v2 share the look.
 */
export default function TimeSlotBooker({ times: raw, contractor, onSelect, isLoading }: Props): ReactElement | null {
    const times = raw.map(withLabel).filter((slot): slot is TimeSlot => slot !== null);
    if (times.length === 0) return null;
    const priceRange = contractor?.packages?.[0]?.price_range;

    return (
        <div className="flex justify-start px-2">
            <div className="flex w-full max-w-[90%] items-start gap-3 sm:max-w-3xl">
                <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-success sm:h-10 sm:w-10">
                    <Calendar className="h-4 w-4 text-white sm:h-5 sm:w-5" />
                </div>
                <div className="flex-1 rounded-xl border border-success/30 bg-success/10 p-4 sm:rounded-2xl sm:p-5">
                    {contractor ? (
                        <div className="mb-4 flex items-center gap-3 border-b border-success/30 pb-3">
                            <div className="flex h-10 w-10 items-center justify-center rounded-full bg-success">
                                <Building2 className="h-5 w-5 text-white" />
                            </div>
                            <div>
                                <p className="text-sm font-semibold text-foreground">{contractor.company_name}</p>
                                {priceRange ? (
                                    <p className="text-xs text-muted-foreground">
                                        {withThousands(priceRange)} for labor
                                    </p>
                                ) : null}
                            </div>
                        </div>
                    ) : null}
                    <p className="mb-3 text-sm font-semibold text-foreground">Select an available time:</p>
                    <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
                        {times.map((slot) => (
                            <button
                                key={`${slot.time_label}-${typeof slot['start'] === 'string' ? slot['start'] : ''}`}
                                type="button"
                                onClick={() => {
                                    onSelect(slot);
                                }}
                                disabled={isLoading}
                                className="flex items-center gap-2 rounded-lg border border-success/30 bg-background px-4 py-3 text-left transition-all hover:border-success hover:bg-success/10 disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <Clock className="h-4 w-4 shrink-0 text-success-ink" />
                                <span className="text-sm font-medium text-foreground">{slot.time_label}</span>
                            </button>
                        ))}
                    </div>
                </div>
            </div>
        </div>
    );
}
