import type { ReactElement } from 'react';
import * as React from 'react';
import { Search, UserCheck, UserPlus } from 'lucide-react';
import { AsYouType, parsePhoneNumberFromString } from 'libphonenumber-js';
import { useMutation } from '@tanstack/react-query';
import { toast } from 'sonner';
import { Input } from '@/admin/ui/input';
import { Button } from '@/admin/ui/button';
import { Label } from '@/admin/ui/label';
import { Badge } from '@/admin/ui/badge';
import { Skeleton } from '@/admin/ui/skeleton';
import { callsApi } from '@/admin/features/calls/api';
import { useCallStore } from '@/admin/features/calls/store';
import { formatRelative } from '@/admin/lib/formatters';
import { serverMessage } from '@/admin/lib/api-client';

function KnownCaller(): ReactElement | null {
    const customer = useCallStore((s) => s.customer);
    const history = useCallStore((s) => s.customerHistory);
    if (!customer) return null;
    return (
        <div className="flex items-center gap-3 rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-success-soft))] p-3">
            <UserCheck className="size-5 text-[hsl(var(--v2-success-fg))]" />
            <div className="flex-1">
                <p className="text-sm font-medium text-[hsl(var(--v2-fg))]">
                    {customer.first_name} {customer.last_name}
                </p>
                <p className="text-xs text-[hsl(var(--v2-fg-muted))]">{customer.email}</p>
            </div>
            {history ? (
                <div className="text-right">
                    <Badge tone="success">{history.appointments_count} jobs</Badge>
                    {history.last_appointment_at ? (
                        <p className="mt-1 text-[10px] text-[hsl(var(--v2-fg-muted))]">
                            Last: {formatRelative(history.last_appointment_at)}
                        </p>
                    ) : null}
                </div>
            ) : null}
        </div>
    );
}

/** While looking up, a placeholder; then the account found, or a note that this is a new caller. */
function LookupResult({ pending, looked }: { pending: boolean; looked: boolean }): ReactElement | null {
    const known = useCallStore((s) => s.customer !== null);
    if (pending) {
        return (
            <div className="space-y-2 rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-1))] p-3">
                <Skeleton className="h-4 w-1/2" />
                <Skeleton className="h-3 w-1/3" />
            </div>
        );
    }
    if (known) return <KnownCaller />;
    if (!looked) return null;
    return (
        <div className="flex items-center gap-3 rounded-[var(--v2-radius-md)] border border-dashed border-[hsl(var(--v2-border-strong))] bg-[hsl(var(--v2-surface-1))] p-3">
            <UserPlus className="size-5 text-[hsl(var(--v2-fg-muted))]" />
            <div>
                <p className="text-sm font-medium text-[hsl(var(--v2-fg))]">New caller</p>
                <p className="text-xs text-[hsl(var(--v2-fg-muted))]">
                    We'll capture their info after confirming the slot.
                </p>
            </div>
        </div>
    );
}

export function LookupForm(): ReactElement {
    const phoneE164 = useCallStore((s) => s.phoneE164);
    const setPhone = useCallStore((s) => s.setPhone);
    const setCustomer = useCallStore((s) => s.setCustomer);

    const [formatted, setFormatted] = React.useState(phoneE164);
    // The rep starts every call on the caller's number.
    const phoneRef = React.useRef<HTMLInputElement>(null);
    React.useEffect(() => {
        phoneRef.current?.focus();
    }, []);

    const mutation = useMutation({
        mutationFn: (phone: string) => callsApi.lookup(phone),
        onSuccess: (data) => {
            setCustomer(data);
            if (data.customer) {
                toast.success(`Welcome back, ${data.customer.first_name}`);
            } else {
                toast.info('New caller. Continue with service info.');
            }
        },
        onError: (err: unknown) => {
            toast.error(serverMessage(err, 'Lookup failed'));
        },
    });

    const onChange = (raw: string) => {
        const typed = new AsYouType('US').input(raw);
        setFormatted(typed);
        const parsed = parsePhoneNumberFromString(typed, 'US');
        setPhone(parsed?.number ?? raw);
    };

    const onLookup = () => {
        const parsed = parsePhoneNumberFromString(formatted || phoneE164, 'US');
        if (!parsed?.isValid()) {
            toast.error('Enter a valid phone number first');
            return;
        }
        setPhone(parsed.number);
        mutation.mutate(parsed.number);
    };

    return (
        <div className="space-y-3">
            <div>
                <Label htmlFor="phone">Caller phone</Label>
                <div className="mt-1.5 flex gap-2">
                    <Input
                        id="phone"
                        ref={phoneRef}
                        placeholder="+1 228 555 1234"
                        value={formatted}
                        onChange={(e) => {
                            onChange(e.target.value);
                        }}
                        onKeyDown={(e) => {
                            if (e.key === 'Enter') onLookup();
                        }}
                    />
                    <Button variant="secondary" onClick={onLookup} loading={mutation.isPending}>
                        <Search className="size-4" /> Look up
                    </Button>
                </div>
            </div>

            <LookupResult pending={mutation.isPending} looked={mutation.isSuccess} />
        </div>
    );
}
