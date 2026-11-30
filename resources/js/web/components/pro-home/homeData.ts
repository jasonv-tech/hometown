import type { AppointmentLite, CrmTaskLite, EarningsStats, LeadLite, QuickStartItem } from '@/components/dashboard';
import { isBusinessToday } from '@/components/dashboard';

export interface StatsData extends EarningsStats {
    activeProjects?: number;
    /** On today's schedule, jobs from earlier today still to close included (Appointment::scheduledToday). */
    todayJobs?: number;
    /** Of today's, the ones whose hour has passed and nobody closed. */
    todayToClose?: number;
    /** Of today's, the ones already started: under way, not still ahead. */
    todayUnderWay?: number;
    /** The whole day, done ones too (Appointment::onToday): the calendar's "Today", as the daily brief counts it. */
    todayAll?: number;
    pastDue?: number;
    completedProjects?: number;
    averageRating?: number | null;
    totalReviews?: number;
}

export interface CrmData {
    pipeline?: { new?: number; contacted?: number; estimated?: number; proposal_sent?: number; total_value?: number };
    tasks_due?: CrmTaskLite[];
    tasks_overdue_count?: number;
    recent_leads?: LeadLite[];
    /** Conversations where the customer wrote last and nobody answers for the pro. */
    waiting_threads?: number;
    customer_count?: number;
    /** Leads still New, as the Leads page's first column counts them. */
    new_leads?: number;
}

export interface SetupProgressPayload {
    items?: QuickStartItem[];
}

// Fallback list, used ONLY when the server fails to ship setup-progress. Hrefs deep-link into specific tabs/fields
// where the user can finish each step.
const DEFAULT_QUICK_START: QuickStartItem[] = [
    {
        key: 'profile',
        label: 'Complete your profile',
        xp: 50,
        done: false,
        href: '/portal/account?focus=first_name',
        icon: 'user',
    },
    {
        key: 'first-review',
        label: 'Get first review',
        xp: 150,
        done: false,
        href: '/portal/contractor/reviews?request=1',
        icon: 'star',
    },
    {
        key: 'invite',
        label: 'Invite a customer',
        xp: 75,
        done: false,
        href: '/portal/contractor/invites?new=1',
        icon: 'user-plus',
    },
];

export const NO_STATS: StatsData = {};
export const NO_CRM: CrmData = {};

/** The setup steps the server ships, or the fallback list when it ships none. */
export function quickStartOf(setupProgress: SetupProgressPayload | QuickStartItem[] | null): QuickStartItem[] {
    return (Array.isArray(setupProgress) ? setupProgress : setupProgress?.items) ?? DEFAULT_QUICK_START;
}

export interface TodayFigures {
    ahead: number;
    underWay: number;
    toClose: number;
    firstToCloseAt: string | null;
}

/**
 * What is still to do today, and then what of today waits to be closed. The server's count first: the list leaves
 * out today's jobs whose hour has passed, which are to close.
 */
export function todayFigures(stats: StatsData, upcoming: AppointmentLite[], pastDue: AppointmentLite[]): TodayFigures {
    const todayCount = stats.todayJobs ?? upcoming.filter((a) => isBusinessToday(a.scheduled_at)).length;
    const toClose = stats.todayToClose ?? 0;
    const underWay = stats.todayUnderWay ?? 0;
    return {
        ahead: Math.max(0, todayCount - toClose - underWay),
        underWay,
        toClose,
        firstToCloseAt: pastDue.find((job) => job.earlier_today)?.scheduled_at ?? null,
    };
}
