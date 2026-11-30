import type { ReactElement } from 'react';
import { Link } from '@inertiajs/react';
import { Card, CardHeader, CardTitle, CardContent, CardDescription } from '@/admin/ui/card';
import { Badge } from '@/admin/ui/badge';
import { Button } from '@/admin/ui/button';
import { Calendar } from 'lucide-react';
import { statusTone } from '../draftStatus';
import { formatDateTZ } from '@/admin/lib/formatters';
import type { Booking } from './types';

export function BookedCard({ appointment }: { appointment: Booking }): ReactElement {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex items-center gap-2">
                    <Calendar className="size-4 text-[hsl(var(--v2-success-fg))]" />
                    Booked
                </CardTitle>
                <CardDescription>This draft converted to an appointment.</CardDescription>
            </CardHeader>
            <CardContent className="space-y-2 text-sm">
                <p className="text-[hsl(var(--v2-fg))]">{appointment.listing_title || 'Appointment'}</p>
                {appointment.company_name ? (
                    <p className="text-xs text-[hsl(var(--v2-fg-muted))]">{appointment.company_name}</p>
                ) : null}
                {appointment.scheduled_at ? (
                    <p className="text-xs text-[hsl(var(--v2-fg-muted))]">{formatDateTZ(appointment.scheduled_at)}</p>
                ) : null}
                <Badge tone={statusTone(appointment.status)}>{appointment.status}</Badge>
                <Button variant="outline" size="sm" className="mt-2" asChild>
                    <Link href={`/dashboard/v2/appointments/${String(appointment.id)}`}>View appointment</Link>
                </Button>
            </CardContent>
        </Card>
    );
}
