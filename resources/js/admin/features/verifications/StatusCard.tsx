import type { ReactElement } from 'react';
import { useState } from 'react';
import { router } from '@inertiajs/react';
import { CheckCircle2, ShieldCheck, XCircle } from 'lucide-react';
import { toast } from 'sonner';
import { Card, CardHeader, CardTitle, CardContent } from '@/admin/ui/card';
import { Badge } from '@/admin/ui/badge';
import { Button } from '@/admin/ui/button';
import { formatRelative } from '@/admin/lib/formatters';
import type { Confirmer } from '@/admin/patterns/confirm-dialog';
import { approvalQuestion } from '@/admin/patterns/approval-question';
import { RejectForm } from './RejectForm';
import { VERIFICATION, type VerificationProps } from './types';

function StatusDates({ contractor }: { contractor: VerificationProps['contractor'] }): ReactElement {
    return (
        <>
            {contractor.verification_submitted_at ? (
                <div className="flex items-center justify-between text-xs">
                    <span className="text-[hsl(var(--v2-fg-muted))]">Submitted</span>
                    <span>{formatRelative(contractor.verification_submitted_at)}</span>
                </div>
            ) : null}
            {contractor.verification_reviewed_at ? (
                <div className="flex items-center justify-between text-xs">
                    <span className="text-[hsl(var(--v2-fg-muted))]">Last reviewed</span>
                    <span>{formatRelative(contractor.verification_reviewed_at)}</span>
                </div>
            ) : null}
            {contractor.verification_rejection_reason ? (
                <p className="rounded-[var(--v2-radius-sm)] bg-[hsl(var(--v2-destructive-soft))] px-3 py-2 text-xs text-[hsl(var(--v2-destructive-fg))]">
                    <strong>Last rejection:</strong> {contractor.verification_rejection_reason}
                </p>
            ) : null}
        </>
    );
}

/** Where the review stands, and the two ways to settle it. */
export function StatusCard({
    contractor,
    documents,
    approval,
    confirm,
}: VerificationProps & { confirm: Confirmer['confirm'] }): ReactElement {
    const [rejectOpen, setRejectOpen] = useState(false);
    const cfg = VERIFICATION[contractor.contractor_verification_status];

    // The question the approval queue asks, from the same rule: this page is the other door to it.
    const approve = async (): Promise<void> => {
        const front = documents.find((d) => d.type === 'id_front');
        const { options, flags } = approvalQuestion({
            ...approval,
            first_name: contractor.first_name,
            id_url: front?.preview_url ?? null,
        });
        if (!(await confirm(options))) return;
        router.post(`/dashboard/v2/verifications/${String(contractor.id)}/approve`, flags, {
            preserveScroll: true,
            onSuccess: (page) => {
                const flash = page.props['flash'] as { error?: string; success?: string } | undefined;
                if (flash?.error) toast.error(flash.error);
                else toast.success(flash?.success ?? 'Contractor verified.');
            },
        });
    };

    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex items-center gap-2">
                    <ShieldCheck className="size-4" />
                    Status
                </CardTitle>
            </CardHeader>
            <CardContent className="space-y-3">
                <div className="flex items-center justify-between">
                    <span className="text-xs text-[hsl(var(--v2-fg-muted))]">Verification</span>
                    <Badge tone={cfg.tone}>{cfg.label}</Badge>
                </div>
                <StatusDates contractor={contractor} />
                <div className="flex flex-col gap-2 border-t border-[hsl(var(--v2-border))] pt-3">
                    <Button onClick={() => void approve()} className="w-full gap-2">
                        <CheckCircle2 className="size-4" />
                        Verify contractor
                    </Button>
                    <Button
                        onClick={() => {
                            setRejectOpen((o) => !o);
                        }}
                        variant="outline"
                        className="w-full gap-2 text-[hsl(var(--v2-destructive-fg))]"
                    >
                        <XCircle className="size-4" />
                        Reject documents
                    </Button>
                    {rejectOpen ? (
                        <RejectForm
                            url={`/dashboard/v2/verifications/${String(contractor.id)}/reject`}
                            placeholder="The license photo is too blurry to read. Upload a clear one and apply again."
                            rows={4}
                            onClose={() => {
                                setRejectOpen(false);
                            }}
                        />
                    ) : null}
                </div>
            </CardContent>
        </Card>
    );
}
