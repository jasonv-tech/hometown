import type { ReactElement, ReactNode } from 'react';
import { MapPin, Phone } from 'lucide-react';
import { formatPhone } from '@/lib/formatters';
import { cn } from '@/lib/utils';
import { StreetAddressForm } from '@/web/components/shared/StreetAddressForm';
import { addressOf, type AppointmentDTO } from './types';

const LABEL = 'text-xs tracking-wider text-muted-foreground uppercase';

function Row({ icon, label, children }: { icon: ReactNode; label: string; children: ReactNode }): ReactElement {
    return (
        <div className="flex items-start gap-2">
            <div className="mt-0.5 text-muted-foreground">{icon}</div>
            <div className="min-w-0 flex-1">
                <p className={LABEL}>{label}</p>
                {children}
            </div>
        </div>
    );
}

export function DetailRow({ icon, label, value }: { icon: ReactNode; label: string; value: string }): ReactElement {
    return (
        <Row icon={icon} label={label}>
            <p className="truncate text-sm font-medium text-foreground">{value}</p>
        </Row>
    );
}

export function PhoneRow({ phone }: { phone: string }): ReactElement {
    return (
        <Row icon={<Phone className="h-4 w-4" />} label="Phone">
            <a
                href={`tel:${phone}`}
                className="text-sm font-medium text-foreground tabular-nums underline-offset-4 hover:underline"
            >
                {formatPhone(phone)}
            </a>
        </Row>
    );
}

/** The street once given here; else the ZIP's area and the ask for a street; else the address on file. */
export function AddressRow({
    appointment,
    proName,
    givenAddress,
    onGiven,
}: {
    appointment: AppointmentDTO;
    proName: string;
    givenAddress: string | null;
    onGiven: (address: string) => void;
}): ReactElement | null {
    const pin = <MapPin className="h-4 w-4" />;
    if (givenAddress) return <DetailRow icon={pin} label="Address" value={givenAddress} />;
    const area = appointment.service_area;
    if (!area && !appointment.ask_for_street) {
        const address = addressOf(appointment);
        return address ? <DetailRow icon={pin} label="Address" value={address} /> : null;
    }
    return (
        <Row icon={pin} label={area ? 'Area' : 'Address'}>
            {area ? <p className="text-sm font-medium text-foreground">{area}</p> : null}
            {appointment.ask_for_street ? (
                <>
                    <p className="mt-0.5 text-xs text-muted-foreground">
                        {proName} doesn’t have your street address yet. Add it so they know where to go.
                    </p>
                    <StreetAddressForm<{ service_address: string }>
                        endpoint={`/portal/client/appointments/${String(appointment.id)}/address`}
                        onSaved={(data) => {
                            onGiven(data.service_address);
                        }}
                    />
                </>
            ) : null}
        </Row>
    );
}

const STEP_NAMES = ['Scheduled', 'On the way', 'Arrived', 'Completed'];

export function Stepper({ current }: { current: number }): ReactElement {
    if (current < 0) {
        return <p className="text-sm text-muted-foreground">This appointment was cancelled.</p>;
    }
    return (
        <div>
            <div className="flex items-center gap-1">
                {STEP_NAMES.map((s, i) => (
                    <div
                        key={s}
                        className={cn('h-1.5 flex-1 rounded-full', current >= i + 1 ? 'bg-primary' : 'bg-muted')}
                    />
                ))}
            </div>
            <div className="mt-1.5 grid grid-cols-4 gap-1 text-center text-[11px] leading-tight text-muted-foreground">
                {STEP_NAMES.map((s, i) => (
                    <span key={s} className={cn(current >= i + 1 ? 'font-semibold text-foreground' : '')}>
                        {s}
                    </span>
                ))}
            </div>
        </div>
    );
}
