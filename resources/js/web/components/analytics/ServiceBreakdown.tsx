import type { ReactElement } from 'react';
import { motion } from 'framer-motion';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import EmptyState from '@/components/ui/EmptyState';
import { listItem, listStagger } from '@/lib/motion';
import { currency, type TopService } from './analyticsData';

function Amount({ dollars }: { dollars: number }): ReactElement {
    return dollars > 0 ? (
        <p className="shrink-0 text-sm font-semibold text-foreground tabular-nums">{currency(dollars)}</p>
    ) : (
        <p className="shrink-0 text-sm text-muted-foreground">No price yet</p>
    );
}

/**
 * One service: the card header's 16 px, so the list lines up under its title. The bar runs to the amount's edge:
 * across a wide card, a short one sat far from its figure.
 */
function ServiceRow({ s, topRevenue, withBar }: { s: TopService; topRevenue: number; withBar: boolean }): ReactElement {
    return (
        <motion.li key={s.title} variants={listItem} className="px-4 py-3.5 transition-colors hover:bg-muted/50">
            <div className="flex items-baseline justify-between gap-3">
                <p className="min-w-0 truncate text-sm font-medium text-foreground">{s.title}</p>
                <Amount dollars={s.revenue} />
            </div>
            <div className="mt-1.5 flex items-center gap-3">
                {/* A set width, so every bar starts at one x whatever the count: "1 job" and "12 jobs" moved them. */}
                <p className="w-16 shrink-0 text-xs text-muted-foreground">
                    {s.count} {s.count === 1 ? 'job' : 'jobs'}
                </p>
                {withBar && s.revenue > 0 && topRevenue > 0 ? (
                    <div aria-hidden className="h-1 flex-1 overflow-hidden rounded-full bg-muted">
                        <div
                            className="h-full rounded-full bg-primary"
                            style={{
                                width: `${String(Math.max(4, Math.round((s.revenue / topRevenue) * 100)))}%`,
                            }}
                        />
                    </div>
                ) : null}
            </div>
        </motion.li>
    );
}

function OtherRow({ otherJobs, otherRevenue }: { otherJobs: number; otherRevenue: number }): ReactElement {
    return (
        <motion.li variants={listItem} className="px-4 py-3.5">
            <div className="flex items-baseline justify-between gap-3">
                <p className="min-w-0 truncate text-sm font-medium text-muted-foreground">Other services</p>
                <Amount dollars={otherRevenue} />
            </div>
            <p className="mt-1.5 text-xs text-muted-foreground">
                {otherJobs} {otherJobs === 1 ? 'job' : 'jobs'}
            </p>
        </motion.li>
    );
}

/** Most work done first, those with no price yet last, as the panel's Top services lists them. */
export function ServiceBreakdown({
    services,
    otherJobs,
    otherRevenue,
}: {
    services: TopService[];
    otherJobs: number;
    otherRevenue: number;
}): ReactElement {
    // A bar under each service, measured against the one with the most work done: a ring of jobs said nothing the list didn't.
    const topRevenue = services[0]?.revenue ?? 0;
    return (
        <Card className="shadow-sm lg:col-span-3">
            <CardHeader>
                <CardTitle className="text-base font-semibold">Service breakdown</CardTitle>
                <CardDescription>Work done per service</CardDescription>
            </CardHeader>
            {services.length === 0 ? (
                // The same empty look, and the same width, as the chart beside it.
                <CardContent>
                    <div className="flex items-center justify-center" style={{ height: 260 }}>
                        <EmptyState
                            className="w-full"
                            title="Not enough data yet"
                            description="No jobs finished in this period."
                        />
                    </div>
                </CardContent>
            ) : (
                <CardContent className="p-0">
                    <motion.ul
                        variants={listStagger}
                        initial="hidden"
                        animate="visible"
                        className="divide-y divide-border"
                    >
                        {services.map((s) => (
                            <ServiceRow key={s.title} s={s} topRevenue={topRevenue} withBar={services.length > 1} />
                        ))}
                        {otherJobs > 0 ? <OtherRow otherJobs={otherJobs} otherRevenue={otherRevenue} /> : null}
                    </motion.ul>
                </CardContent>
            )}
        </Card>
    );
}
