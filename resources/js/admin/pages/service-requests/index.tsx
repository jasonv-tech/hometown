import * as React from 'react';
import { Head, router } from '@inertiajs/react';
import { Shell } from '@/admin/layouts/shell';
import { Button } from '@/admin/ui/button';
import { Card, CardContent } from '@/admin/ui/card';
import { Input } from '@/admin/ui/input';
import { firstError, sendJson, usePasswordConfirm } from '@/components/security/usePasswordConfirm';

interface ServiceRequest {
    id: number;
    public_id: string;
    name: string;
    specialty: string;
    unit: string;
    regions: string[];
    status: string;
    created_at: string | null;
}

/** What the reviewer sets, each with the words and unit a person reads on the form. */
const FIELDS = [
    ['trade', 'Trade (slug)', ''],
    ['action', 'Task (slug)', ''],
    ['setup_hours', 'Setup', 'hours'],
    ['hours_per_unit', 'Per unit', 'hours'],
    ['min_hours', 'Minimum', 'hours'],
    ['crew_size', 'Crew size', 'people'],
    ['hourly_band_min', 'Low hourly rate', 'USD'],
    ['hourly_band_max', 'High hourly rate', 'USD'],
    ['typical_hourly', 'Typical hourly rate', 'USD'],
] as const;

/** Approving or declining asks for the password again, in a dialog, then shows the list as it now stands. */
function Approve({ request }: { request: ServiceRequest }) {
    const { run: confirmed, dialog } = usePasswordConfirm();
    const [error, setError] = React.useState<string | null>(null);
    const decide = async (action: 'approve' | 'reject', body: Record<string, string>): Promise<void> => {
        setError(null);
        const result = await confirmed(() =>
            sendJson(`/dashboard/v2/service-requests/${String(request.id)}/${action}`, 'POST', body),
        );
        if (result === null) return;
        if (result.ok) router.reload();
        else setError(firstError(result.data));
    };
    const [hours, setHours] = React.useState<Record<string, string>>({
        trade: '',
        action: '',
        setup_hours: '0.5',
        hours_per_unit: '1',
        min_hours: '1',
        crew_size: '1',
        hourly_band_min: '45',
        hourly_band_max: '95',
        typical_hourly: '65',
    });

    return (
        <div className="space-y-2">
            <div className="grid grid-cols-2 gap-3 sm:grid-cols-3">
                {FIELDS.map(([field, label, unit]) => (
                    <label key={field} className={field === 'trade' || field === 'action' ? 'col-span-2 grid gap-1.5 sm:col-span-1' : 'grid gap-1.5'}>
                        <span className="text-xs font-medium text-[hsl(var(--v2-fg-muted))]">
                            {label}
                            {unit === '' ? null : <span className="font-normal"> · {unit}</span>}
                        </span>
                        <Input
                            value={hours[field] ?? ''}
                            inputMode={unit === '' ? 'text' : 'decimal'}
                            onChange={(e) => {
                                setHours({ ...hours, [field]: e.target.value });
                            }}
                        />
                    </label>
                ))}
            </div>
            <div className="flex flex-col gap-2 sm:flex-row">
                <Button
                    size="sm"
                    onClick={() => {
                        void decide('approve', hours);
                    }}
                >
                    Approve with these hours
                </Button>
                <Button
                    size="sm"
                    variant="outline"
                    onClick={() => {
                        void decide('reject', {});
                    }}
                >
                    Decline
                </Button>
            </div>
            {error !== null && (
                <p role="alert" className="text-sm text-[hsl(var(--v2-destructive-fg))]">
                    {error}
                </p>
            )}
            {dialog}
        </div>
    );
}

/** Services pros asked for: the reviewer sets the hours by hand, and approval makes the service bookable and priced. */
export default function ServiceRequestsIndex({ requests }: { requests: ServiceRequest[] }): React.ReactElement {
    return (
        <Shell
            title="Service requests"
            subtitle="Services pros asked Hometown to price. Approve one with the hours someone in the trade gives."
        >
            <Head title="Service requests · Admin" />
            <div className="space-y-3">
                {requests.length === 0 && <p className="text-sm text-[hsl(var(--v2-fg-muted))]">No requests.</p>}
                {requests.map((request) => (
                    <Card key={request.id}>
                        <CardContent className="space-y-3 p-4">
                            <p className="font-medium">
                                {request.name}{' '}
                                <span className="text-xs text-[hsl(var(--v2-fg-muted))]">
                                    {request.specialty} · {request.unit} · {request.regions.join(', ')} ·{' '}
                                    {request.status}
                                </span>
                            </p>
                            {request.status === 'submitted' && <Approve request={request} />}
                        </CardContent>
                    </Card>
                ))}
            </div>
        </Shell>
    );
}
