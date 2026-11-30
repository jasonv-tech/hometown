import type { MouseEvent, ReactElement } from 'react';
import { Calendar, MapPin, DollarSign, Info, Wrench, CheckCircle, XCircle } from 'lucide-react';
import type { ChatThread, ThreadAppointment } from '@/hooks/chat/types';
import { pressable } from '@/lib/pressable';
import ChatStatusBadge from './ChatStatusBadge';
import { visitDay, visitTime } from './chatTimes';

function dollars(amount: number | string): string {
    return `$${Number(amount).toLocaleString()}`;
}

/** The price as the job states it: its range, two different ends, or one amount. */
function priceOf(appt: ThreadAppointment | null | undefined): string | null {
    if (appt?.price_range) return appt.price_range;
    if (appt?.price_min && appt.price_max && appt.price_min !== appt.price_max) {
        return `${dollars(appt.price_min)}-${dollars(appt.price_max)}`;
    }
    return appt?.price_min ? dollars(appt.price_min) : null;
}

function initialsAvatar(name: string, background: string, color: string): string {
    return `https://ui-avatars.com/api/?name=${encodeURIComponent(name)}&background=${background}&color=${color}&size=96`;
}

/** The pro sees the customer's initials; the customer sees the pro's logo, or its initials. */
function avatarOf(appt: ThreadAppointment | null | undefined, name: string, isContractor: boolean): string {
    if (isContractor) return initialsAvatar(name, 'e5e5e5', '525252');
    const avatar = appt?.provider_avatar;
    if (!avatar) return initialsAvatar(name, '16a34a', 'ffffff');
    return avatar.startsWith('http') ? avatar : `${window.location.origin}/storage/${avatar}`;
}

function participantOf(chat: ChatThread, isContractor: boolean): string {
    const appt = chat.appointment_data;
    if (isContractor) return appt?.client_name || 'Client';
    return appt?.provider_name || chat.chat_name || 'Provider';
}

function ClosedNote({ status }: { status: string | undefined }): ReactElement {
    return (
        <div className="mt-1 flex items-center gap-1 text-xs text-muted-foreground">
            {status === 'completed' ? (
                <>
                    <CheckCircle className="h-3 w-3 text-success-ink" />
                    <span>Completed</span>
                </>
            ) : (
                <>
                    <XCircle className="h-3 w-3 text-danger-ink" />
                    <span>Cancelled</span>
                </>
            )}
        </div>
    );
}

function JobLines({ appt, price }: { appt: ThreadAppointment | null | undefined; price: string | null }): ReactElement {
    return (
        <>
            {appt?.service_type && (
                <div className="mb-0.5 flex items-center gap-1.5 text-xs text-muted-foreground">
                    <Wrench className="h-3.5 w-3.5 text-foreground opacity-70" />
                    <span className="truncate">{appt.service_type}</span>
                </div>
            )}
            {appt?.scheduled_at && (
                <div className="flex items-center gap-1 text-xs text-muted-foreground">
                    <Calendar className="h-3 w-3 opacity-60" />
                    <span>{visitDay(appt.scheduled_at)}</span>
                    <span className="mx-0.5 opacity-40">·</span>
                    <span>{visitTime(appt.scheduled_at)}</span>
                </div>
            )}
            {price && (
                <div className="mt-0.5 flex items-center gap-1 text-xs font-semibold text-success-ink">
                    <DollarSign className="h-3 w-3" />
                    <span>{price}</span>
                </div>
            )}
        </>
    );
}

function ItemActions({
    appt,
    isContractor,
    onOpenLocation,
    onOpenDetails,
}: {
    appt: ThreadAppointment | null;
    isContractor: boolean;
    onOpenLocation: (address: string) => void;
    onOpenDetails: (appointmentId: number) => void;
}): ReactElement {
    const address = appt?.address;
    const openLocation = (e: MouseEvent) => {
        e.stopPropagation();
        if (address) onOpenLocation(address);
    };
    const openDetails = (e: MouseEvent) => {
        e.stopPropagation();
        if (appt) onOpenDetails(appt.id);
    };
    return (
        <div className="flex flex-shrink-0 flex-col gap-1.5">
            {isContractor && address ? (
                <button
                    type="button"
                    onClick={openLocation}
                    className="flex h-8 w-8 items-center justify-center rounded-lg bg-primary text-primary-foreground shadow-sm transition-colors hover:bg-[#D3AA2C]"
                    title="Open in Maps"
                    aria-label="Open in Maps"
                >
                    <MapPin className="h-4 w-4" />
                </button>
            ) : null}
            <button
                type="button"
                onClick={openDetails}
                className="flex h-8 w-8 items-center justify-center rounded-lg bg-muted text-muted-foreground transition-colors hover:bg-muted/80"
                title="View Details"
                aria-label="View Details"
            >
                <Info className="h-4 w-4" />
            </button>
        </div>
    );
}

export default function ChatItemAppointment({
    chat,
    isContractor,
    isActive,
    onClick,
    onOpenLocation,
    onOpenDetails,
}: {
    chat: ChatThread;
    isContractor: boolean;
    isActive: boolean;
    onClick: () => void;
    onOpenLocation: (address: string) => void;
    onOpenDetails: (appointmentId: number) => void;
}): ReactElement {
    const appt = chat.appointment_data ?? null;
    const isClosed = appt?.is_closed ?? false;
    const participantName = participantOf(chat, isContractor);
    const status = appt?.status;
    // The price is the customer's to see, and only while the job is open.
    const price = isContractor || isClosed ? null : priceOf(appt);

    return (
        <div
            {...pressable(onClick)}
            className={`flex cursor-pointer items-start gap-3 px-4 py-3.5 transition-all duration-150 ${
                isActive ? 'border-l-2 border-primary bg-muted' : 'border-l-2 border-transparent hover:bg-muted/60'
            } ${isClosed ? 'opacity-65' : ''} `}
        >
            <img
                src={avatarOf(appt, participantName, isContractor)}
                alt={participantName}
                className="h-11 w-11 flex-shrink-0 rounded-full border border-border/50 object-cover shadow-sm"
            />

            <div className="min-w-0 flex-1">
                <div className="mb-0.5 flex items-center justify-between gap-2">
                    <span className="truncate text-sm font-semibold text-foreground">{participantName}</span>
                    <ChatStatusBadge status={status} size="xs" />
                </div>
                <JobLines appt={appt} price={price} />
                {isClosed && <ClosedNote status={status} />}
            </div>

            <ItemActions
                appt={appt}
                isContractor={isContractor}
                onOpenLocation={onOpenLocation}
                onOpenDetails={onOpenDetails}
            />
        </div>
    );
}
