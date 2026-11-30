import { Head, Link } from '@inertiajs/react';
import type { ReactElement } from 'react';
import { ArrowLeft } from 'lucide-react';
import { Shell } from '@/admin/layouts/shell';
import { Button } from '@/admin/ui/button';
import { useConfirm } from '@/admin/patterns/confirm-dialog';
import { DocumentsCard } from '@/admin/features/verifications/DocumentsCard';
import { CompanyCard, ContractorCard } from '@/admin/features/verifications/PeopleCards';
import { StatusCard } from '@/admin/features/verifications/StatusCard';
import type { VerificationProps } from '@/admin/features/verifications/types';

export default function VerificationDetail({ contractor, documents, approval }: VerificationProps): ReactElement {
    const { confirm, ConfirmDialog } = useConfirm();
    const fullName = [contractor.first_name, contractor.last_name].filter(Boolean).join(' ').trim() || contractor.email;
    const company = contractor.companies?.[0];

    return (
        <>
            <Head title={`${fullName} · Verification`} />
            {ConfirmDialog}
            <Shell
                breadcrumbs={[{ label: 'Verifications', href: '/dashboard/v2/verifications' }, { label: fullName }]}
                title={fullName}
            >
                <div className="mb-4">
                    <Button variant="ghost" size="sm" asChild>
                        <Link href="/dashboard/v2/verifications" className="gap-1.5">
                            <ArrowLeft className="size-3.5" />
                            Back to queue
                        </Link>
                    </Button>
                </div>
                <div className="grid grid-cols-1 gap-4 lg:grid-cols-3">
                    <div className="space-y-4 lg:col-span-2">
                        <DocumentsCard documents={documents} />
                    </div>
                    <div className="space-y-4">
                        <StatusCard
                            contractor={contractor}
                            documents={documents}
                            approval={approval}
                            confirm={confirm}
                        />
                        <ContractorCard contractor={contractor} fullName={fullName} />
                        {company ? <CompanyCard company={company} /> : null}
                    </div>
                </div>
            </Shell>
        </>
    );
}
