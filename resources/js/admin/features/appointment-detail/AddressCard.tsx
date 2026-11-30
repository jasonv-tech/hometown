import type { ReactElement } from 'react';
import { Home, MapPin, Phone } from 'lucide-react';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/admin/ui/card';
import { Badge } from '@/admin/ui/badge';
import { noStreetYet } from '@/admin/lib/address';
import { formatPhone } from '@/admin/lib/formatters';
import type { Address, Appointment, NoAccount } from './appointment';

function SitePhone({ phone }: { phone: string | null }): ReactElement | null {
    if (!phone) return null;
    return (
        <p className="mt-1 text-xs text-[hsl(var(--v2-fg-muted))]">
            <Phone className="mr-1 inline size-3" /> Contact at site: {formatPhone(phone)}
        </p>
    );
}

/** The job's own address. A ZIP or a town is where the job is, not an address to drive to. */
function JobAddress({
    address,
    area,
    phone,
}: {
    address: string;
    area: string | null;
    phone: string | null;
}): ReactElement {
    return (
        <div className="rounded-[var(--v2-radius-md)] border-2 border-[hsl(var(--v2-primary))] bg-[hsl(var(--v2-primary-soft))] p-3">
            <div className="flex items-center gap-2">
                <Home className="size-4 text-[hsl(var(--v2-fg))]" />
                <span className="font-medium text-[hsl(var(--v2-fg))]">This job</span>
            </div>
            {/* A ZIP or a town is where the job is, not an address to drive to. */}
            <p className="mt-1 text-[hsl(var(--v2-fg))]">{area ? noStreetYet(area) : address}</p>
            <SitePhone phone={phone} />
        </div>
    );
}

function DefaultAddress({
    defaultAddress,
    area,
    phone,
}: {
    defaultAddress: Address;
    area: string | null;
    phone: string | null;
}): ReactElement {
    return (
        <div className="rounded-[var(--v2-radius-md)] border-2 border-[hsl(var(--v2-primary))] bg-[hsl(var(--v2-primary-soft))] p-3">
            <div className="flex items-center gap-2">
                <Home className="size-4 text-[hsl(var(--v2-fg))]" />
                {defaultAddress.label ? (
                    <span className="font-medium text-[hsl(var(--v2-fg))]">{defaultAddress.label}</span>
                ) : null}
                {defaultAddress.is_default ? <Badge tone="primary">Default</Badge> : null}
            </div>
            <p className="mt-1 text-[hsl(var(--v2-fg))]">
                {defaultAddress.line1 ? (
                    <>
                        {defaultAddress.line1}
                        {defaultAddress.city ? `, ${defaultAddress.city}` : ''}
                        {defaultAddress.state ? ` ${defaultAddress.state}` : ''}
                        {defaultAddress.zipcode ? ` ${defaultAddress.zipcode}` : ''}
                    </>
                ) : (
                    // An account with only a ZIP saved: where it is, and what is missing.
                    noStreetYet(area, defaultAddress)
                )}
            </p>
            <SitePhone phone={phone} />
        </div>
    );
}

function OtherAddresses({
    addresses,
    defaultAddress,
}: {
    addresses: Address[];
    defaultAddress: Address | null;
}): ReactElement {
    return (
        <div>
            <p className="mb-2 text-xs font-semibold tracking-wide text-[hsl(var(--v2-fg-muted))] uppercase">
                Other addresses on file
            </p>
            <ul className="grid grid-cols-1 gap-2 md:grid-cols-2 lg:grid-cols-3">
                {addresses
                    .filter((a) => a.id !== defaultAddress?.id)
                    .map((a) => (
                        <li
                            key={a.id}
                            className="flex items-start gap-2 rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] p-2 text-xs"
                        >
                            <Home className="mt-0.5 size-3 text-[hsl(var(--v2-fg-muted))]" />
                            <div>
                                {a.label ? <p className="font-medium text-[hsl(var(--v2-fg))]">{a.label}</p> : null}
                                <p className="text-[hsl(var(--v2-fg))]">
                                    {a.line1}
                                    {a.city ? `, ${a.city}` : ''}
                                    {a.state ? ` ${a.state}` : ''}
                                    {a.zipcode ? ` ${a.zipcode}` : ''}
                                </p>
                            </div>
                        </li>
                    ))}
            </ul>
        </div>
    );
}

function Where({
    appointment,
    area,
    defaultAddress,
}: {
    appointment: Appointment;
    area: string | null;
    defaultAddress: Address | null;
}): ReactElement {
    const phone = appointment.contact_phone;
    if (appointment.service_address)
        return <JobAddress address={appointment.service_address} area={area} phone={phone} />;
    if (defaultAddress) return <DefaultAddress defaultAddress={defaultAddress} area={area} phone={phone} />;
    return <p className="text-[hsl(var(--v2-fg-muted))]">No address for this appointment yet.</p>;
}

/** Where the pro is going: the job's address, or the customer's default one. */
export function AddressCard({
    appointment,
    noAccount,
    area,
}: {
    appointment: Appointment;
    noAccount: NoAccount | null;
    area: string | null;
}): ReactElement {
    // The account's addresses are the customer's only when the customer has the account.
    const addresses = noAccount ? [] : (appointment.user?.addresses ?? []);
    const defaultAddress = addresses.find((a) => a.is_default) ?? addresses[0] ?? null;
    return (
        <Card className="lg:col-span-3">
            <CardHeader>
                <CardTitle className="flex items-center gap-2">
                    <MapPin className="size-4 text-[hsl(var(--v2-fg))]" />
                    Service address
                </CardTitle>
                <CardDescription>
                    Where the pro is going: the job’s address, or the customer’s default one.
                </CardDescription>
            </CardHeader>
            <CardContent className="space-y-3 text-sm">
                <Where appointment={appointment} area={area} defaultAddress={defaultAddress} />
                {addresses.length > 1 ? <OtherAddresses addresses={addresses} defaultAddress={defaultAddress} /> : null}
            </CardContent>
        </Card>
    );
}
