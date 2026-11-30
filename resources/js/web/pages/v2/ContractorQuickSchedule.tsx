import { createElement, useState, type ReactElement } from 'react';
import { CalendarDays, ChevronLeft, ChevronRight } from 'lucide-react';
import { toast } from 'sonner';
import { PageShell } from '@/components/layouts/PageShell';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { usePageProps } from '@/hooks/usePageProps';
import type { PortalPageProps } from '@/types/user';
import { STEPS, StepIndicator } from '@/web/components/quick-schedule/StepIndicator';
import { StepCustomer } from '@/web/components/quick-schedule/StepCustomer';
import { StepReview } from '@/web/components/quick-schedule/StepReview';
import { StepSchedule } from '@/web/components/quick-schedule/StepSchedule';
import { StepService } from '@/web/components/quick-schedule/StepService';
import { scheduleJob } from '@/web/components/quick-schedule/submit';
import type { CustomerData, RecentCustomer, ScheduleData, ServiceData } from '@/web/components/quick-schedule/types';

interface Prefill {
    id: number;
    name: string;
    email: string | null;
    phone: string | null;
}

const NO_CUSTOMER: CustomerData = { existingId: null, name: '', email: '', phone: '' };
const NO_SERVICE: ServiceData = { type: '', description: '', pricingMode: 'manual', price: '', aiEstimate: null };

/** Arriving from a customer's "Schedule" shortcut, the flow starts with that person selected. */
function startingCustomer(prefill: Prefill | null): CustomerData {
    return prefill
        ? { existingId: prefill.id, name: prefill.name, email: prefill.email ?? '', phone: prefill.phone ?? '' }
        : NO_CUSTOMER;
}

/** The calendar's "+ Schedule" puts the day and time in the link, so the pro lands on the schedule step filled. */
function startingSchedule(): ScheduleData {
    const params = new URLSearchParams(window.location.search);
    return {
        date: params.get('date') ?? '',
        time: params.get('time') ?? '',
        duration: params.get('duration') ?? '60',
        notes: '',
    };
}

/** Each step goes on once it has what it needs: someone, a service, a day and a time. */
function stepDone(step: number, customer: CustomerData, service: ServiceData, schedule: ScheduleData): boolean {
    const checks = [
        () => Boolean(customer.existingId || customer.name.trim()),
        () => Boolean(service.type),
        () => Boolean(schedule.date && schedule.time),
        () => true,
    ];
    return checks[step]?.() ?? false;
}

function Navigation({
    step,
    canAdvance,
    submitting,
    onBack,
    onNext,
    onSubmit,
}: {
    step: number;
    canAdvance: boolean;
    submitting: boolean;
    onBack: () => void;
    onNext: () => void;
    onSubmit: () => void;
}): ReactElement {
    const last = step >= STEPS.length - 1;
    return (
        <div className="mt-6 flex items-center justify-between pb-8">
            <Button variant="outline" onClick={onBack} disabled={step === 0} className="gap-1.5">
                <ChevronLeft className="h-4 w-4" />
                Back
            </Button>
            {last ? (
                <Button onClick={onSubmit} disabled={submitting || !canAdvance} className="gap-1.5">
                    {submitting ? 'Scheduling…' : 'Schedule job'}
                    <CalendarDays className="h-4 w-4" />
                </Button>
            ) : (
                <Button onClick={onNext} disabled={!canAdvance} className="gap-1.5">
                    Next
                    <ChevronRight className="h-4 w-4" />
                </Button>
            )}
        </div>
    );
}

export default function ContractorQuickSchedule({ user, profileContext }: PortalPageProps): ReactElement {
    const recentCustomers = usePageProps<RecentCustomer[]>('recent-customers', []);
    // Who a customer's "Schedule" link names, by id: the server's record, nothing personal in the link.
    const prefill = usePageProps<Prefill | null>('prefill-customer', null);
    const [step, setStep] = useState(0);
    const [submitting, setSubmitting] = useState(false);
    const [customer, setCustomer] = useState(() => startingCustomer(prefill));
    const [service, setService] = useState(NO_SERVICE);
    const [schedule, setSchedule] = useState(startingSchedule);
    const current = STEPS[step] ?? STEPS[0];

    const submit = async (): Promise<void> => {
        setSubmitting(true);
        const result = await scheduleJob(customer, service, schedule);
        setSubmitting(false);
        if (!result.ok) {
            toast.error(result.message);
            return;
        }
        toast.success(result.message);
        // The new job, on the projects list, a moment after the toast.
        setTimeout(() => {
            window.location.href = result.redirect;
        }, 800);
    };

    const body = [
        <StepCustomer key="customer" data={customer} onChange={setCustomer} recentCustomers={recentCustomers} />,
        <StepService key="service" data={service} onChange={setService} />,
        <StepSchedule key="schedule" data={schedule} onChange={setSchedule} />,
        <StepReview key="review" customer={customer} service={service} schedule={schedule} onEditStep={setStep} />,
    ][step];

    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="contractor-quick-schedule"
            title="Schedule a job"
        >
            <div className="max-w-2xl">
                <div className="mb-8">
                    <StepIndicator steps={STEPS} activeIndex={step} />
                </div>
                <Card>
                    <CardHeader className="pb-2">
                        <CardTitle className="flex items-center gap-2 text-lg">
                            {current && createElement(current.icon, { className: 'w-5 h-5 text-foreground' })}
                            {current?.label}
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="pt-4">{body}</CardContent>
                </Card>
                <Navigation
                    step={step}
                    canAdvance={stepDone(step, customer, service, schedule)}
                    submitting={submitting}
                    onBack={() => {
                        setStep((p) => Math.max(0, p - 1));
                    }}
                    onNext={() => {
                        setStep((p) => Math.min(STEPS.length - 1, p + 1));
                    }}
                    onSubmit={() => void submit()}
                />
            </div>
        </PageShell>
    );
}
