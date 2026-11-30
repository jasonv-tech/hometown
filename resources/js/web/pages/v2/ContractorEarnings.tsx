import { useState, type ReactElement } from 'react';
import { motion } from 'framer-motion';
import { Button } from '@/components/ui/button';
import { useDeeplinkAction } from '@/web/hooks/useDeeplinkAction';
import { SetEarningsGoalDialog } from '@/web/components/dialogs/SetEarningsGoalDialog';
import { PageShell } from '@/components/layouts/PageShell';
import { ChartCard } from '@/components/ui/ChartCard';
import { NoCompanyState } from '@/components/shared/NoCompanyState';
import { usePageProps, usePageFlag } from '@/hooks/usePageProps';
import { fadeIn } from '@/lib/motion';
import type { PortalPageProps } from '@/types/user';
import { PeriodPicker } from '@/web/components/shared/PeriodPicker';
import {
    ByService,
    EarningsKpis,
    currency,
    useSeriesOption,
    type SeriesPoint,
    type ServiceRow,
    type Totals,
} from '@/web/components/earnings/EarningsParts';

const NO_TOTALS: Totals = { earned: 0, jobsCompleted: 0, avgPerJob: null, unpricedJobs: 0 };

function Earnings(): ReactElement {
    const series = usePageProps<SeriesPoint[]>('series', []);
    const byService = usePageProps<ServiceRow[]>('by-service', []);
    const totals = usePageProps<Totals>('totals', NO_TOTALS);
    const seriesOption = useSeriesOption(series);
    return (
        <>
            <EarningsKpis totals={totals} />
            <motion.div variants={fadeIn} initial="hidden" animate="visible">
                <ChartCard
                    title="Daily earnings"
                    subtitle="What finished jobs earned each day, at what you charged"
                    option={series.length ? seriesOption : null}
                    empty={series.length === 0}
                    emptyMessage="Finish a job to see your earnings here."
                />
            </motion.div>
            <ByService byService={byService} />
        </>
    );
}

export default function ContractorEarningsV2({ user, profileContext }: PortalPageProps): ReactElement {
    const noCompany = usePageFlag('no-company');
    const period = usePageProps<string>('period', '30d');
    const [goal, setGoal] = useState(usePageProps<number | null>('goal', null));
    const [goalOpen, setGoalOpen] = useState(false);
    useDeeplinkAction('goal', () => {
        setGoalOpen(true);
    });

    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="contractor-earnings"
            eyebrow="MONEY"
            title="Earnings"
            subtitle="The jobs you finished, at what you charged. The money you took in is under Payments."
            actions={
                <div className="flex items-center gap-2">
                    <Button
                        variant="outline"
                        className="h-9"
                        onClick={() => {
                            setGoalOpen(true);
                        }}
                    >
                        {goal ? `Goal: ${currency(goal)} a month` : 'Set a monthly goal'}
                    </Button>
                    <PeriodPicker period={period} />
                </div>
            }
        >
            <SetEarningsGoalDialog open={goalOpen} onOpenChange={setGoalOpen} initialGoal={goal} onSaved={setGoal} />
            {noCompany ? <NoCompanyState /> : <Earnings />}
        </PageShell>
    );
}
