import type { ReactElement } from 'react';
import { Pencil } from 'lucide-react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { formatDollars } from '@/lib/formatters';

/*  Types                                                              */

import type { CustomerData, ServiceData, ScheduleData } from '@/web/components/quick-schedule/types';
import { DURATION_OPTIONS } from '@/web/components/quick-schedule/StepSchedule';

function dateLabel(dateStr: string): string {
    if (!dateStr) return 'Not set';
    const d = new Date(dateStr + 'T00:00:00');
    return isNaN(d.getTime())
        ? dateStr
        : d.toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' });
}

/** "14:30" as "2:30 PM". */
function timeLabel(timeStr: string): string {
    if (!timeStr) return 'Not set';
    const [hours = 0, minutes = 0] = timeStr.split(':').map(Number);
    return `${String(hours % 12 || 12)}:${String(minutes).padStart(2, '0')} ${hours >= 12 ? 'PM' : 'AM'}`;
}

function priceLabel(service: ServiceData): string {
    if (service.pricingMode === 'ai') {
        return service.aiEstimate
            ? `${formatDollars(service.aiEstimate.suggested)}, Homie’s estimate`
            : 'Not estimated yet';
    }
    return service.price ? formatDollars(Number(service.price)) : 'Not set';
}

function sectionsOf(customer: CustomerData, service: ServiceData, schedule: ScheduleData) {
    const duration = DURATION_OPTIONS.find((o) => o.value === schedule.duration)?.label ?? schedule.duration + ' min';
    return [
        {
            title: 'Customer',
            step: 0,
            rows: [
                { label: 'Name', value: customer.name || 'Not set' },
                { label: 'Email', value: customer.email || 'Not provided' },
                { label: 'Phone', value: customer.phone || 'Not provided' },
            ],
        },
        {
            title: 'Service',
            step: 1,
            rows: [
                { label: 'Type', value: service.type || 'Not set' },
                { label: 'Description', value: service.description || 'None' },
                { label: 'Price', value: priceLabel(service) },
            ],
        },
        {
            title: 'Schedule',
            step: 2,
            rows: [
                { label: 'Date', value: dateLabel(schedule.date) },
                { label: 'Time', value: timeLabel(schedule.time) },
                { label: 'Duration', value: duration },
                ...(schedule.notes ? [{ label: 'Notes', value: schedule.notes }] : []),
            ],
        },
    ];
}

/** Everything the job will be, by step, each with its way back to change it. */
export function StepReview({
    customer,
    service,
    schedule,
    onEditStep,
}: {
    customer: CustomerData;
    service: ServiceData;
    schedule: ScheduleData;
    onEditStep: (step: number) => void;
}): ReactElement {
    const sections = sectionsOf(customer, service, schedule);
    return (
        <div className="space-y-4">
            <p className="text-sm text-muted-foreground">Review all details before scheduling.</p>
            {sections.map((section) => (
                <Card key={section.title} className="overflow-hidden">
                    <CardHeader className="flex flex-row items-center justify-between bg-muted/30 px-4 py-3">
                        <CardTitle className="text-sm font-semibold">{section.title}</CardTitle>
                        <Button
                            variant="ghost"
                            size="sm"
                            className="h-7 text-xs"
                            onClick={() => {
                                onEditStep(section.step);
                            }}
                        >
                            <Pencil className="mr-1 h-3 w-3" />
                            Edit
                        </Button>
                    </CardHeader>
                    <CardContent className="space-y-2 px-4 py-3">
                        {section.rows.map((row) => (
                            <div key={row.label} className="flex justify-between text-sm">
                                <span className="text-muted-foreground">{row.label}</span>
                                <span className="max-w-[60%] truncate text-right font-medium">{row.value}</span>
                            </div>
                        ))}
                    </CardContent>
                </Card>
            ))}
        </div>
    );
}

/*  Main Component                                                     */
