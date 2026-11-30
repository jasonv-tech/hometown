import type { ReactElement } from 'react';
import {
    IconCircleCheck as CheckCircle2,
    IconClock as Clock,
    IconShieldCheck as ShieldCheck,
    IconX as XCircle,
} from '@/components/icons';
import { cn } from '@/lib/utils';
import type { VerificationStatus } from './verificationData';

interface Look {
    tone: string;
    icon: ReactElement;
    title: string;
    body: string;
}

const LOOKS: Record<VerificationStatus, Look> = {
    verified: {
        tone: 'border-success/30 bg-success/10',
        icon: <CheckCircle2 className="h-6 w-6 text-success-ink" />,
        title: "You're verified",
        body: 'New customers can book you through Homie, your scheduling assistant. Keep your service area and calendar up to date.',
    },
    under_review: {
        tone: 'border-border bg-muted',
        icon: <Clock className="h-6 w-6 text-warning-ink" />,
        title: 'Under review',
        body: 'Our team is reviewing your documents and emails you when it is done. Until then Homie doesn’t book you with new customers, and your network, referrals and customer invites stay closed. Your own jobs, customers, quotes and invoices work now.',
    },
    rejected: {
        tone: 'border-destructive/30 bg-destructive/10',
        icon: <XCircle className="h-6 w-6 text-danger-ink" />,
        title: 'Not verified yet',
        body: 'Replace the document our team flagged and send it again. We’ll review it and email you.',
    },
    unverified: {
        tone: 'border-border bg-muted/30',
        icon: <ShieldCheck className="h-6 w-6 text-foreground" />,
        title: 'Get verified to receive jobs from new customers',
        body: 'You can use your pro tools right now. Upload your ID (a license and insurance are optional) and our team will review it. Once you’re approved, new customers can book you through Homie.',
    },
};

/** Where the pro stands, and what it means for them; a rejection says the team's reason when it gave one. */
export function StatusHero({
    status,
    rejectionReason,
}: {
    status: VerificationStatus;
    rejectionReason: string | null;
}): ReactElement {
    const look = LOOKS[status];
    const body = status === 'rejected' && rejectionReason ? rejectionReason : look.body;
    return (
        <div className={cn('bento-tile flex flex-col gap-3 p-4 sm:flex-row sm:items-start sm:gap-4 sm:p-5', look.tone)}>
            <div className="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-background shadow-sm">
                {look.icon}
            </div>
            <div className="min-w-0 flex-1">
                <h2 className="font-display text-lg font-semibold tracking-tight text-foreground sm:text-xl">
                    {look.title}
                </h2>
                <p className="mt-1 text-sm leading-relaxed text-muted-foreground">{body}</p>
            </div>
        </div>
    );
}
