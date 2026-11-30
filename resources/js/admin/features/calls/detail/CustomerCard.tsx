import type { ReactElement } from 'react';
import { Link } from '@inertiajs/react';
import { Card, CardHeader, CardTitle, CardContent, CardDescription } from '@/admin/ui/card';
import { Badge } from '@/admin/ui/badge';
import { Button } from '@/admin/ui/button';
import { Home, Mail, MapPin, Phone, User as UserIcon } from 'lucide-react';
import type { CallDraftRecord, Customer } from './types';

function addressLineOf(draft: CallDraftRecord): string {
    const addr = draft.address_json;
    return [addr?.street, [addr?.city, addr?.state].filter(Boolean).join(', '), addr?.zipcode]
        .filter(Boolean)
        .join(' · ');
}

function FileAddresses({ customer }: { customer: Customer }): ReactElement {
    return (
        <div className="border-t border-[hsl(var(--v2-border))] pt-3">
            <p className="mb-2 text-xs font-semibold tracking-wide text-[hsl(var(--v2-fg-muted))] uppercase">
                Addresses on file
            </p>
            <ul className="space-y-1.5">
                {customer.addresses.map((a) => (
                    <li key={a.id} className="flex items-center gap-2 text-xs text-[hsl(var(--v2-fg))]">
                        <Home className="size-3 text-[hsl(var(--v2-fg-muted))]" />
                        {a.label ? <span className="font-medium">{a.label}:</span> : null}
                        <span>
                            {a.line1}
                            {a.city ? `, ${a.city}` : ''}
                            {a.state ? ` ${a.state}` : ''}
                            {a.zipcode ? ` ${a.zipcode}` : ''}
                        </span>
                        {a.is_default ? <Badge tone="primary">Default</Badge> : null}
                    </li>
                ))}
            </ul>
        </div>
    );
}

/** What the rep typed, else what the account has, else a dash. */
function contactOf(
    draft: CallDraftRecord,
    customer: Customer | null,
): Record<'name' | 'phone' | 'email' | 'address', string> {
    return {
        name: draft.contact_name || (customer ? `${customer.first_name} ${customer.last_name}`.trim() : '—'),
        phone: draft.phone_e164 || customer?.phone || '—',
        email: draft.contact_email || customer?.email || '—',
        address: addressLineOf(draft) || '—',
    };
}

function ContactRow({ icon, value }: { icon: ReactElement; value: string }): ReactElement {
    return (
        <div className="flex items-center gap-2">
            {icon}
            <span className="text-[hsl(var(--v2-fg))]">{value}</span>
        </div>
    );
}

const ICON = 'size-3.5 text-[hsl(var(--v2-fg-muted))]';

function ContactGrid({ draft, customer }: { draft: CallDraftRecord; customer: Customer | null }): ReactElement {
    const c = contactOf(draft, customer);
    return (
        <div className="grid grid-cols-2 gap-3">
            <ContactRow icon={<UserIcon className={ICON} />} value={c.name} />
            <ContactRow icon={<Phone className={ICON} />} value={c.phone} />
            <ContactRow icon={<Mail className={ICON} />} value={c.email} />
            <ContactRow icon={<MapPin className={ICON} />} value={c.address} />
        </div>
    );
}

export function CustomerCard({ draft, customer }: { draft: CallDraftRecord; customer: Customer | null }): ReactElement {
    return (
        <Card className="lg:col-span-2">
            <CardHeader>
                <div className="flex items-start justify-between">
                    <div>
                        <CardTitle className="flex items-center gap-2">
                            <UserIcon className="size-4 text-[hsl(var(--v2-fg))]" />
                            Customer
                        </CardTitle>
                        <CardDescription>
                            {customer
                                ? 'Linked to an existing account'
                                : 'Captured at call time, not linked to an account yet'}
                        </CardDescription>
                    </div>
                    {customer ? (
                        <Button variant="outline" size="sm" asChild>
                            <Link href={`/dashboard/v2/users/${String(customer.id)}`}>Open profile</Link>
                        </Button>
                    ) : null}
                </div>
            </CardHeader>
            <CardContent className="space-y-3 text-sm">
                <ContactGrid draft={draft} customer={customer} />
                {customer && customer.addresses.length > 0 ? <FileAddresses customer={customer} /> : null}
            </CardContent>
        </Card>
    );
}
