import type { ReactElement } from 'react';
import { Head } from '@inertiajs/react';
import { Shell } from '@/admin/layouts/shell';
import { useConfirm } from '@/admin/patterns/confirm-dialog';
import { HeaderActions } from '@/admin/features/contractor-detail/HeaderActions';
import { NetworkRow, ReputationCard } from '@/admin/features/contractor-detail/NetworkCards';
import { PlanCard } from '@/admin/features/contractor-detail/PlanCard';
import { FeaturesCard } from '@/admin/features/contractor-features/FeaturesCard';
import type { ContractorDetailProps } from '@/admin/features/contractor-detail/types';
import { ContactCard } from '@/admin/patterns/contact-card';
import { CompanyCard, StatsRow, UpcomingCard } from '@/admin/features/contractor-detail/WorkCards';

export default function ContractorDetail({
    contractor,
    service_area,
    upcoming_appointments,
    stats,
    reputation,
    recent_referrals = [],
    connections = [],
    plan = null,
    features,
}: ContractorDetailProps): ReactElement {
    const company = contractor.companies[0];
    const name = `${contractor.first_name} ${contractor.last_name}`;
    const { confirm, ConfirmDialog } = useConfirm();

    return (
        <>
            <Head title={name} />
            {ConfirmDialog}
            <Shell
                breadcrumbs={[{ label: 'Contractors', href: '/dashboard/v2/contractors' }, { label: name }]}
                title={name}
                actions={<HeaderActions contractor={contractor} companyId={company?.id} confirm={confirm} />}
            >
                <StatsRow stats={stats} />
                {plan ? <PlanCard plan={plan} contractor={contractor} /> : null}
                <FeaturesCard contractorId={contractor.id} checklist={features} />
                {reputation ? <ReputationCard reputation={reputation} /> : null}
                <NetworkRow referrals={recent_referrals} connections={connections} />
                <div className="mt-6 grid grid-cols-1 gap-4 lg:grid-cols-3">
                    <ContactCard email={contractor.email} phone={contractor.phone} />
                    {company ? <CompanyCard company={company} serviceAreaName={service_area} /> : null}
                    <UpcomingCard
                        appointments={upcoming_appointments}
                        nameQuery={encodeURIComponent(contractor.first_name)}
                    />
                </div>
            </Shell>
        </>
    );
}
