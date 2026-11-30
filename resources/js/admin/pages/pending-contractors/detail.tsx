import type { ReactElement } from 'react';
import * as React from 'react';
import { Head, router } from '@inertiajs/react';
import { Check, X, Send } from 'lucide-react';
import { toast } from 'sonner';
import { Shell } from '@/admin/layouts/shell';
import { Card, CardHeader, CardTitle, CardContent, CardDescription } from '@/admin/ui/card';
import { Button } from '@/admin/ui/button';
import { Label } from '@/admin/ui/label';
import { Textarea } from '@/admin/ui/textarea';
import { useConfirm } from '@/admin/patterns/confirm-dialog';
import { formatRelative } from '@/admin/lib/formatters';
import { approvalQuestion } from '@/admin/patterns/approval-question';
import {
    ApprovalFacts,
    BusinessCard,
    ContactWithDocuments,
    type PendingDetailProps,
} from '@/admin/features/approvals/pending/DetailCards';

function DecisionCard({ contractor }: PendingDetailProps): ReactElement {
    const [notes, setNotes] = React.useState('');
    const { confirm, ask, ConfirmDialog } = useConfirm();
    const ready = contractor.ready;

    const act = (action: 'approve' | 'reject' | 'remind', fields: Record<string, string | number> = {}): void => {
        router.post(`/dashboard/v2/pending-contractors/${String(contractor.id)}/${action}`, fields, {
            preserveScroll: true,
            // A refusal comes back as a flash on a visit Inertia counts as a success: read the flash.
            onSuccess: (page) => {
                const flash = page.props['flash'] as { error?: string; success?: string; info?: string } | undefined;
                if (flash?.error) toast.error(flash.error);
                else if (flash?.info) toast.info(flash.info);
                else if (flash?.success) toast.success(flash.success);
            },
        });
    };

    // The same question the queue asks, with what happens to the pro in each line.
    const approve = async (): Promise<void> => {
        const { options, flags } = approvalQuestion(contractor);
        if (await confirm(options)) act('approve', { ...flags, ...(notes.trim() ? { notes: notes.trim() } : {}) });
    };

    // The pro is emailed the reason, and stays hidden from customers until they apply again.
    const reject = async (): Promise<void> => {
        const reason = await ask({
            title: `Reject ${contractor.first_name}?`,
            description:
                'They stay hidden from customers and get an email with the reason below, so they can fix it and apply again.',
            confirmLabel: 'Reject',
            reason: {
                label: 'What they need to fix',
                placeholder: 'The license photo is too blurry to read. Upload a clear one and apply again.',
            },
        });
        if (reason !== null) act('reject', { notes: reason });
    };

    return (
        <Card>
            {ConfirmDialog}
            <CardHeader>
                <CardTitle>Decision</CardTitle>
                <CardDescription>
                    {ready
                        ? 'Their profile is complete and their ID is in. Approving lets customers book them.'
                        : 'If you approve now, we’ll list what’s still missing before you confirm.'}
                </CardDescription>
            </CardHeader>
            <CardContent className="space-y-3">
                <ApprovalFacts contractor={contractor} />
                <div>
                    <Label htmlFor="notes">Note for the log (optional)</Label>
                    <Textarea
                        id="notes"
                        rows={3}
                        value={notes}
                        onChange={(e) => {
                            setNotes(e.target.value);
                        }}
                    />
                </div>
                <div className="flex flex-wrap gap-2">
                    {contractor.missing.length > 0 ? (
                        <Button
                            size="sm"
                            variant="ghost"
                            onClick={() => {
                                act('remind');
                            }}
                        >
                            <Send className="size-3.5" /> Remind
                        </Button>
                    ) : null}
                    <Button size="sm" variant="outline" onClick={() => void reject()}>
                        <X className="size-3.5" /> Reject
                    </Button>
                    <Button size="sm" variant={ready ? 'primary' : 'outline'} onClick={() => void approve()}>
                        <Check className="size-3.5" /> Approve
                    </Button>
                </div>
            </CardContent>
        </Card>
    );
}

export default function PendingContractorDetail({ contractor }: PendingDetailProps): ReactElement {
    const name = `${contractor.first_name} ${contractor.last_name}`;
    return (
        <>
            <Head title={`Approval: ${name}`.trim()} />
            <Shell
                breadcrumbs={[
                    { label: 'Pending approvals', href: '/dashboard/v2/pending-contractors' },
                    { label: name },
                ]}
                title={name}
                subtitle={contractor.created_at ? `Signed up ${formatRelative(contractor.created_at)}` : undefined}
            >
                <div className="grid grid-cols-1 gap-4 lg:grid-cols-3">
                    <ContactWithDocuments contractor={contractor} />
                    <DecisionCard contractor={contractor} />
                    <BusinessCard companies={contractor.companies} />
                </div>
            </Shell>
        </>
    );
}
