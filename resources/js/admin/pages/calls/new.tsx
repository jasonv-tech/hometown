import type { ReactElement } from 'react';
import { Head } from '@inertiajs/react';
import { Phone, ClipboardList, MessageSquare } from 'lucide-react';
import { Shell } from '@/admin/layouts/shell';
import { Card, CardHeader, CardTitle, CardDescription, CardContent } from '@/admin/ui/card';
import { Badge } from '@/admin/ui/badge';
import { Button } from '@/admin/ui/button';
import { LookupForm } from '@/admin/features/calls/components/LookupForm';
import { ServiceForm } from '@/admin/features/calls/components/ServiceForm';
import { LiveQuoteCard } from '@/admin/features/calls/components/LiveQuoteCard';
import { ContactForm } from '@/admin/features/calls/components/ContactForm';
import { CopilotPanel } from '@/admin/features/calls/components/CopilotPanel';
import { CommitBar } from '@/admin/features/calls/components/CommitBar';
import { useCallStore } from '@/admin/features/calls/store';
import { useCallStart, useDraftAutosave, type ResumeDraft } from '@/admin/features/calls/useCallSetup';

interface Props {
    idempotency_key: string;
    recent_drafts?: { id: number; phone_e164: string | null; service_type: string | null; updated_at: string }[];
    preferred_company?: { id: number; name: string } | null;
    prefill_phone?: string | null;
    prefill_user_id?: number | null;
    resume_draft?: ResumeDraft | null;
}

/** The three steps the rep fills in, top to bottom. */
function CallSteps(): ReactElement {
    return (
        <div className="space-y-4">
            <Card>
                <CardHeader>
                    <div className="flex items-center gap-2">
                        <Phone className="size-4 text-[hsl(var(--v2-fg))]" />
                        <CardTitle>1 · Caller</CardTitle>
                    </div>
                    <CardDescription>Enter the customer's phone to look them up.</CardDescription>
                </CardHeader>
                <CardContent>
                    <LookupForm />
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <div className="flex items-center gap-2">
                        <ClipboardList className="size-4 text-[hsl(var(--v2-fg))]" />
                        <CardTitle>2 · Service</CardTitle>
                    </div>
                    <CardDescription>Describe what the customer needs. We'll quote in real time.</CardDescription>
                </CardHeader>
                <CardContent>
                    <ServiceForm />
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>3 · Confirm contact</CardTitle>
                    <CardDescription>Only after the customer agrees to a slot and price.</CardDescription>
                </CardHeader>
                <CardContent>
                    <ContactForm />
                </CardContent>
            </Card>
        </div>
    );
}

export default function NewCallPage({
    idempotency_key,
    recent_drafts = [],
    preferred_company = null,
    prefill_phone = null,
    prefill_user_id = null,
    resume_draft = null,
}: Props): ReactElement {
    const status = useCallStore((s) => s.status);
    const preferredCompanyName = useCallStore((s) => s.preferredCompanyName);
    useCallStart({ idempotency_key, preferred_company, prefill_phone, prefill_user_id, resume_draft });
    useDraftAutosave();

    return (
        <>
            <Head title="New call" />
            <Shell
                breadcrumbs={[{ label: 'New call' }]}
                title="New call"
                footer={<CommitBar />}
                actions={
                    <div className="flex items-center gap-2">
                        {preferredCompanyName ? (
                            <Badge tone="primary">Booking with {preferredCompanyName}</Badge>
                        ) : null}
                        <Button variant="outline" asChild>
                            <a href="/dashboard/v2/calls/drafts">Drafts ({recent_drafts.length})</a>
                        </Button>
                    </div>
                }
            >
                <div className="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)_minmax(0,1fr)]">
                    <CallSteps />
                    <div className="space-y-4">
                        <div className="sticky top-4">
                            <LiveQuoteCard loading={status === 'quoting'} />
                        </div>
                    </div>

                    <div className="space-y-4">
                        <div className="sticky top-4">
                            <div className="mb-2 flex items-center gap-2 text-xs font-medium tracking-wide text-[hsl(var(--v2-fg-muted))] uppercase">
                                <MessageSquare className="size-3.5" />
                                AI Copilot
                            </div>
                            <CopilotPanel />
                        </div>
                    </div>
                </div>
            </Shell>
        </>
    );
}
