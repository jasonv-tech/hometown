import type { ReactElement } from 'react';
import { Activity, DollarSign, Heart, Users } from 'lucide-react';
import { motion } from 'framer-motion';
import { KpiStatCard } from '@/components/shared/KpiStatCard';
import { fadeIn } from '@/lib/motion';
import { formatCents } from './customersData';

/** Counted by the server over every customer, not the page on screen. */
export interface BookStats {
    total: number;
    booked: number;
    avg_health: number | null;
    work_done_cents: number;
    /** Finished jobs with no customer on file: with the total above, every finished job with a price. */
    work_not_on_file?: { cents: number; jobs: number };
    /** Finished jobs with no price yet: counted once the pro gives it. */
    unpriced_jobs?: number;
}

/** What the work-done tile adds under its figure: work with no customer on file, else jobs with no price. */
function workNote(stats: BookStats | null): string | undefined {
    const notOnFile = stats?.work_not_on_file?.jobs ? stats.work_not_on_file : null;
    if (notOnFile) {
        const jobs = notOnFile.jobs === 1 ? '1 job' : `${String(notOnFile.jobs)} jobs`;
        return `Plus ${formatCents(notOnFile.cents)} from ${jobs} with no customer on file`;
    }
    const unpriced = stats?.unpriced_jobs;
    if (!unpriced) return undefined;
    return `${String(unpriced)} finished ${unpriced === 1 ? 'job has' : 'jobs have'} no price yet`;
}

export function CustomerStats({ stats, total }: { stats: BookStats | null; total: number }): ReactElement {
    return (
        <motion.div
            variants={fadeIn}
            initial="hidden"
            animate="visible"
            className="grid grid-cols-2 gap-4 md:grid-cols-4"
        >
            <KpiStatCard
                label="Total"
                value={(stats?.total ?? total).toLocaleString()}
                icon={Users}
                accentColor="indigo"
            />
            <KpiStatCard
                label="With a job booked"
                value={String(stats?.booked ?? 0)}
                icon={Activity}
                accentColor="emerald"
            />
            <KpiStatCard
                label="Average health"
                value={stats?.avg_health != null ? String(stats.avg_health) : 'Not scored yet'}
                icon={Heart}
                accentColor="amber"
            />
            <KpiStatCard
                label="Work done"
                value={formatCents(stats?.work_done_cents ?? 0)}
                sub={workNote(stats)}
                icon={DollarSign}
                accentColor="sky"
            />
        </motion.div>
    );
}
