import { useState, type ReactElement } from 'react';
import { Star } from 'lucide-react';
import { motion } from 'framer-motion';
import { Button } from '@/components/ui/button';
import { useDeeplinkAction } from '@/web/hooks/useDeeplinkAction';
import { RequestReviewDialog } from '@/web/components/dialogs/RequestReviewDialog';
import { listStagger } from '@/lib/motion';
import { PageShell } from '@/components/layouts/PageShell';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { ChartCard } from '@/components/ui/ChartCard';
import EmptyState from '@/components/ui/EmptyState';
import { NoCompanyState } from '@/components/shared/NoCompanyState';
import { usePageProps, usePageFlag } from '@/hooks/usePageProps';
import type { PortalPageProps } from '@/types/user';
import {
    ReviewKpis,
    ReviewRow,
    ScoreDistribution,
    useTrendOption,
    type Aggregate,
    type ReviewItem,
    type TrendPoint,
} from '@/web/components/pro-reviews/ReviewParts';

const NO_AGGREGATE: Aggregate = { count: 0, avg: null, distribution: { 1: 0, 2: 0, 3: 0, 4: 0, 5: 0 } };

function RecentReviews({ items }: { items: ReviewItem[] }): ReactElement {
    return (
        <Card className="mt-6 shadow-sm">
            <CardHeader>
                <CardTitle className="text-base font-semibold">Recent reviews</CardTitle>
                <CardDescription>Most recent 50</CardDescription>
            </CardHeader>
            <CardContent className="p-0">
                {items.length === 0 ? (
                    <p className="p-6 text-sm text-muted-foreground">No reviews to show.</p>
                ) : (
                    <motion.div variants={listStagger} initial="hidden" animate="visible">
                        <ul className="divide-y divide-border">
                            {items.map((r) => (
                                <ReviewRow key={r.id} r={r} />
                            ))}
                        </ul>
                    </motion.div>
                )}
            </CardContent>
        </Card>
    );
}

function Reviews({ aggregate }: { aggregate: Aggregate }): ReactElement {
    const items = usePageProps<ReviewItem[]>('items', []);
    const trend = usePageProps<TrendPoint[]>('trend', []);
    const trendOption = useTrendOption(trend);
    const newReviews = trend.reduce((sum, point) => sum + point.count, 0);
    return (
        <>
            <ReviewKpis aggregate={aggregate} newReviews={newReviews} />
            <ScoreDistribution aggregate={aggregate} />
            <ChartCard
                className="shadow-sm"
                title="Rating trend"
                subtitle="Average rating by day, last 90 days"
                option={trend.length ? trendOption : null}
                empty={trend.length === 0}
                emptyMessage="No reviews in the last 90 days."
            />
            <RecentReviews items={items} />
        </>
    );
}

export default function ContractorReviewsV2({ user, profileContext }: PortalPageProps): ReactElement {
    const noCompany = usePageFlag('no-company');
    const aggregate = usePageProps<Aggregate>('aggregate', NO_AGGREGATE);
    const [requestOpen, setRequestOpen] = useState(false);
    useDeeplinkAction('request', () => {
        setRequestOpen(true);
    });
    const ask = (
        <Button
            onClick={() => {
                setRequestOpen(true);
            }}
        >
            Ask for a review
        </Button>
    );

    return (
        <PageShell
            user={user}
            profileContext={profileContext}
            currentPage="contractor-reviews"
            title="Reviews"
            subtitle="What your customers say about you."
            actions={ask}
        >
            <RequestReviewDialog open={requestOpen} onOpenChange={setRequestOpen} />
            {noCompany ? (
                <NoCompanyState />
            ) : aggregate.count === 0 ? (
                <EmptyState
                    icon={<Star className="h-6 w-6" />}
                    title="No reviews yet"
                    description="When a customer rates a finished job, the review shows up here and on your public page."
                    action={ask}
                />
            ) : (
                <Reviews aggregate={aggregate} />
            )}
        </PageShell>
    );
}
