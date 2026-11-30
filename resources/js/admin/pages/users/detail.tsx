import type { ReactElement } from 'react';
import { Head, Link } from '@inertiajs/react';
import { Calendar, MapPin, PhoneCall, Mail, Phone } from 'lucide-react';
import { Shell } from '@/admin/layouts/shell';
import { Card, CardHeader, CardTitle, CardContent, CardDescription } from '@/admin/ui/card';
import { Badge } from '@/admin/ui/badge';
import { Button } from '@/admin/ui/button';
import { EmptyState } from '@/admin/patterns/empty-state';
import { StatusRows } from '@/admin/patterns/appointment-list';
import { formatPhone, formatRelative } from '@/admin/lib/formatters';

interface Appointment {
    id: number;
    scheduled_at: string | null;
    status: string | number;
    service: string;
    contractor: string;
    price: number | null;
    price_min: number | null;
    price_max: number | null;
}

interface Address {
    id: number;
    label: string | null;
    line1: string;
    line2: string | null;
    city: string | null;
    state: string | null;
    zipcode: string | null;
    is_default: boolean;
}

interface Props {
    user: {
        id: number;
        first_name: string;
        last_name: string;
        email: string;
        phone: string | null;
        is_active: boolean;
        appointments_count: number;
        created_at: string;
    };
    appointments: Appointment[];
    addresses: Address[];
}

type UserData = Props['user'];

function ContactCard({ user }: { user: UserData }): ReactElement {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Contact</CardTitle>
                <CardDescription>Joined {formatRelative(user.created_at)}</CardDescription>
            </CardHeader>
            <CardContent className="space-y-2 text-sm">
                <p className="flex items-center gap-2">
                    <Mail className="size-3.5 text-[hsl(var(--v2-fg-muted))]" /> {user.email}
                </p>
                <p className="flex items-center gap-2">
                    <Phone className="size-3.5 text-[hsl(var(--v2-fg-muted))]" />{' '}
                    {user.phone ? formatPhone(user.phone) : '—'}
                </p>
            </CardContent>
        </Card>
    );
}

function AppointmentsCard({ user, appointments }: { user: UserData; appointments: Appointment[] }): ReactElement {
    return (
        <Card className="lg:col-span-2">
            <CardHeader>
                <div className="flex items-center justify-between">
                    <div>
                        <CardTitle>Appointments ({user.appointments_count})</CardTitle>
                        {user.appointments_count > appointments.length ? (
                            <CardDescription>Showing the latest {appointments.length}.</CardDescription>
                        ) : null}
                    </div>
                    <Button size="sm" variant="outline" asChild>
                        <Link href={`/dashboard/v2/appointments?q=${encodeURIComponent(user.first_name)}`}>
                            All bookings
                        </Link>
                    </Button>
                </div>
            </CardHeader>
            <CardContent>
                {appointments.length === 0 ? (
                    <EmptyState
                        icon={Calendar}
                        title="No bookings yet"
                        description="When this customer books a service, it will appear here."
                    />
                ) : (
                    <StatusRows jobs={appointments} detail={(a) => a.contractor} />
                )}
            </CardContent>
        </Card>
    );
}

function AddressCard({ a }: { a: Address }): ReactElement {
    return (
        <div className="rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] p-3 text-sm">
            <div className="flex items-center gap-2">
                <MapPin className="size-3.5 text-[hsl(var(--v2-fg-muted))]" />
                <p className="font-medium text-[hsl(var(--v2-fg))]">{a.label ?? 'Address'}</p>
                {a.is_default ? <Badge tone="primary">Default</Badge> : null}
            </div>
            <p className="mt-1 text-[hsl(var(--v2-fg-muted))]">
                {a.line1 ? (
                    `${a.line1}${a.line2 ? `, ${a.line2}` : ''}`
                ) : (
                    <span className="italic">Street not added yet</span>
                )}
            </p>
            <p className="text-[hsl(var(--v2-fg-muted))]">
                {[a.city, [a.state, a.zipcode].filter(Boolean).join(' ')].filter(Boolean).join(', ')}
            </p>
        </div>
    );
}

function AddressesCard({ addresses }: { addresses: Address[] }): ReactElement {
    return (
        <Card className="lg:col-span-3">
            <CardHeader>
                <div className="flex items-center justify-between">
                    <CardTitle>Addresses</CardTitle>
                    <Button size="sm" variant="outline" asChild>
                        <Link href="/dashboard/v2/client-addresses">All addresses</Link>
                    </Button>
                </div>
            </CardHeader>
            <CardContent>
                {addresses.length === 0 ? (
                    <EmptyState
                        icon={MapPin}
                        title="No addresses saved"
                        description="Addresses are captured when booking or added manually."
                    />
                ) : (
                    <div className="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-3">
                        {addresses.map((a) => (
                            <AddressCard key={a.id} a={a} />
                        ))}
                    </div>
                )}
            </CardContent>
        </Card>
    );
}

export default function UserDetail({ user, appointments, addresses }: Props): ReactElement {
    const name = `${user.first_name} ${user.last_name}`;
    return (
        <>
            <Head title={name} />
            <Shell
                breadcrumbs={[{ label: 'Users', href: '/dashboard/v2/users' }, { label: name }]}
                title={name}
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <Badge tone={user.is_active ? 'success' : 'destructive'}>
                            {user.is_active ? 'Active' : 'Suspended'}
                        </Badge>
                        {/* This person's full history as a customer. */}
                        <Button asChild variant="outline">
                            <Link href={`/dashboard/v2/customers/${String(user.id)}`}>Customer view</Link>
                        </Button>
                        <Button asChild>
                            <Link href={`/dashboard/v2/calls/new?user_id=${String(user.id)}`}>
                                <PhoneCall className="size-3.5" /> Book a job
                            </Link>
                        </Button>
                    </div>
                }
            >
                <div className="grid grid-cols-1 gap-4 lg:grid-cols-3">
                    <ContactCard user={user} />
                    <AppointmentsCard user={user} appointments={appointments} />
                    <AddressesCard addresses={addresses} />
                </div>
            </Shell>
        </>
    );
}
