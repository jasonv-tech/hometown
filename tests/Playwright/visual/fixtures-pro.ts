import { times } from './times';

/** The pro portal pages, the first half. */
export const proFixtures = {
    'contractor-dashboard': {
        stats: { activeProjects: 12, completedProjects: 128, totalEarnings: 18450, averageRating: 4.8, pending: 3 },
        'upcoming-appointments': [
            {
                id: 1,
                scheduled_at: new Date(Date.now() + 86_400_000).toISOString(),
                status: 'scheduled',
                price: 180,
                user: { first_name: 'Sarah', last_name: 'Kim' },
                listing: { title: 'Lawn mowing' },
            },
            {
                id: 2,
                scheduled_at: new Date(Date.now() + 2 * 86_400_000).toISOString(),
                status: 'scheduled',
                price: 240,
                user: { first_name: 'Marco', last_name: 'López' },
                listing: { title: 'Hedge trim' },
            },
        ],
        'recent-appointments': times(10, (i) => ({
            id: 100 + i,
            scheduled_at: new Date(Date.now() - i * 86_400_000).toISOString(),
            status: 'completed',
            price: 120 + i * 15,
            user: { first_name: 'Client', last_name: `#${String(i + 1)}` },
            listing: { title: i % 2 ? 'Hedge trim' : 'Lawn mowing' },
        })),
        'active-quests': [
            {
                id: 1,
                status: 'in_progress',
                progress: 60,
                quest_definition: { title: 'Complete 10 jobs', xp_value: 200 },
            },
            {
                id: 2,
                status: 'in_progress',
                progress: 25,
                quest_definition: { title: 'Earn $1k in a week', xp_value: 150 },
            },
        ],
        progress: { level: 6, xp: 420, xp_to_next_level: 600, xp_current_level: 420 },
        rank: { tier: 'Gold', level: 6 },
    },

    'contractor-projects': {
        projects: times(14, (i) => ({
            id: i + 1,
            scheduled_at: new Date(Date.now() + (i - 5) * 86_400_000).toISOString(),
            status: ['scheduled', 'on_route', 'arrived', 'in_progress', 'completed', 'cancelled'][i % 6],
            price: 100 + i * 20,
            user: {
                id: i + 1,
                first_name: 'Client',
                last_name: `#${String(i + 1)}`,
                email: `client${String(i + 1)}@demo.test`,
                phone: '+1 555 0100',
            },
            listing: { id: 1, title: ['Lawn service', 'Hedge trim', 'Power wash', 'Gutter cleaning'][i % 4] },
        })),
        stats: { scheduled: 6, on_route: 2, arrived: 1, in_progress: 3, completed: 38, cancelled: 2, rescheduled: 1 },
    },

    'contractor-analytics': {
        period: '30d',
        range: { from: '2026-03-20', to: '2026-04-20' },
        'revenue-series': times(21, (i) => ({
            date: new Date(Date.now() - (20 - i) * 86_400_000).toISOString().slice(0, 10),
            total: 80 + Math.round(Math.sin(i / 3) * 40 + 80 + i * 6),
        })),
        'jobs-by-status': { scheduled: 8, in_progress: 3, completed: 42, cancelled: 2 },
        funnel: { scheduled: 8, in_progress: 3, completed: 42, cancelled: 2 },
        'top-services': [
            { listing_id: 1, title: 'Lawn mowing', count: 18, revenue: 2700 },
            { listing_id: 2, title: 'Hedge trim', count: 12, revenue: 1680 },
            { listing_id: 3, title: 'Power wash', count: 8, revenue: 2400 },
            { listing_id: 4, title: 'Gutter clean', count: 4, revenue: 760 },
        ],
        'rating-trend': times(14, (i) => ({
            date: new Date(Date.now() - (13 - i) * 86_400_000).toISOString().slice(0, 10),
            avg: +(4.5 + Math.random() * 0.5).toFixed(2),
            count: 1 + (i % 3),
        })),
    },

    'contractor-reviews': {
        aggregate: {
            count: 47,
            avg: 4.82,
            dimensions: {
                communication: 4.9,
                timeliness: 4.7,
                manners: 4.95,
                expertise: 4.8,
                cleanup: 4.6,
                profession: 4.85,
            },
            distribution: { 5: 38, 4: 6, 3: 2, 2: 1, 1: 0 },
        },
        items: times(8, (i) => ({
            id: i + 1,
            stars: 5 - (i % 3),
            title: i % 2 ? 'Great work' : 'Prompt and friendly',
            comment: 'Arrived on time, finished faster than quoted, left the site spotless. Would hire again.',
            created_at: new Date(Date.now() - i * 5 * 86_400_000).toISOString(),
            client: { first_name: 'Client', last_name: `#${String(i + 1)}` },
        })),
        trend: times(20, (i) => ({
            date: new Date(Date.now() - (19 - i) * 86_400_000).toISOString().slice(0, 10),
            avg: 4.5 + (i % 4) * 0.12,
            count: 1 + (i % 3),
        })),
    },

    'contractor-invoices': {
        invoices: times(10, (i) => ({
            id: i + 1,
            number: `INV-2026-${String(i + 1).padStart(4, '0')}`,
            status: ['draft', 'issued', 'paid', 'void'][i % 4],
            currency: 'USD',
            subtotal: 150 + i * 20,
            tax: 0,
            total: 150 + i * 20,
            issued_at: new Date(Date.now() - i * 86_400_000).toISOString(),
            due_at: new Date(Date.now() - i * 86_400_000 + 14 * 86_400_000).toISOString(),
            client: {
                id: i + 1,
                first_name: 'Client',
                last_name: `#${String(i + 1)}`,
                email: `c${String(i + 1)}@demo.test`,
            },
        })),
        summary: { total_draft: 2, total_issued: 4, total_paid: 12, outstanding: 860, collected_this_month: 3240 },
        clients: [{ id: 1, name: 'Sarah Kim', email: 'sarah@demo.test' }],
    },

    'contractor-earnings': {
        period: '30d',
        range: { from: '2026-03-20', to: '2026-04-20' },
        series: times(21, (i) => ({
            date: new Date(Date.now() - (20 - i) * 86_400_000).toISOString().slice(0, 10),
            earned: 50 + Math.round(Math.random() * 180),
        })),
        'by-service': [
            { title: 'Lawn mowing', revenue: 2700, jobs: 18 },
            { title: 'Hedge trim', revenue: 1680, jobs: 12 },
            { title: 'Power wash', revenue: 2400, jobs: 8 },
        ],
        totals: { earned: 6780, jobsCompleted: 38, avgPerJob: 178.4, pendingPayouts: 920 },
        payouts: [
            {
                id: 1,
                amount: 2400,
                currency: 'USD',
                period_start: '2026-04-01',
                period_end: '2026-04-14',
                status: 'paid',
                processed_at: new Date().toISOString(),
            },
            {
                id: 2,
                amount: 920,
                currency: 'USD',
                period_start: '2026-04-15',
                period_end: '2026-04-20',
                status: 'pending',
            },
        ],
    },

    'contractor-referrals': {
        passing: [
            {
                id: 1,
                status: 'open',
                reason: 'Out of town this week',
                commission_bps: 1000,
                expires_at: new Date(Date.now() + 2 * 86_400_000).toISOString(),
                appointment: {
                    id: 10,
                    listing_title: 'Lawn service',
                    scheduled_at: new Date(Date.now() + 86_400_000).toISOString(),
                },
            },
        ],
        available: [
            {
                id: 2,
                status: 'open',
                reason: 'Double-booked',
                commission_bps: 500,
                expires_at: new Date(Date.now() + 86_400_000).toISOString(),
                appointment: {
                    id: 11,
                    listing_title: 'Hedge trim',
                    scheduled_at: new Date(Date.now() + 2 * 86_400_000).toISOString(),
                },
                from: { id: 5, first_name: 'Marco', last_name: 'López' },
            },
            {
                id: 3,
                status: 'open',
                reason: 'Outside my area',
                commission_bps: 800,
                expires_at: new Date(Date.now() + 5 * 86_400_000).toISOString(),
                from: { id: 6, first_name: 'Alex', last_name: 'Brown' },
            },
        ],
        history: [],
        stats: { passed_count: 4, claimed_count: 2, open_count: 1 },
        appointments: [
            { id: 101, title: 'Lawn service', scheduled_at: new Date(Date.now() + 86_400_000).toISOString() },
        ],
    },

    'contractor-network': {
        connections: [
            {
                id: 1,
                status: 'accepted',
                trust_level: 2,
                contact: { id: 5, first_name: 'Marco', last_name: 'López', email: 'marco@demo.test' },
            },
            {
                id: 2,
                status: 'pending',
                trust_level: 0,
                contact: { id: 6, first_name: 'Alex', last_name: 'Brown', email: 'alex@demo.test' },
            },
        ],
        'invites-received': [
            {
                id: 9,
                status: 'pending',
                from: { id: 7, first_name: 'Priya', last_name: 'Sharma' },
                created_at: new Date().toISOString(),
            },
        ],
        directory: times(6, (i) => ({
            id: i + 20,
            first_name: 'Pro',
            last_name: `#${String(i + 1)}`,
            email: `pro${String(i + 1)}@demo.test`,
        })),
        stats: { accepted: 1, pending_sent: 1, pending_received: 1 },
    },
};
