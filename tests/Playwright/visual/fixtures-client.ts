import { times } from './times';

/** The customer portal pages, the first half. */
export const clientFixtures = {
    'client-dashboard': {
        user: {
            id: 1,
            first_name: 'Abraham',
            last_name: 'Carreola',
            email: 'abraham@example.com',
            is_contractor: false,
            active_profile: 'client',
        },
        upcoming: [
            {
                id: 101,
                status: 'scheduled',
                scheduled_at: new Date(Date.now() + 86_400_000).toISOString(),
                price: 180,
                company: { id: 10, name: 'Green Thumb Co', logo_url: null },
                listing: { id: 1, title: 'Lawn mowing' },
            },
            {
                id: 102,
                status: 'on_route',
                scheduled_at: new Date(Date.now() + 2 * 3_600_000).toISOString(),
                price: 320,
                company: { id: 11, name: 'Aqua Plumbing', logo_url: null },
                listing: { id: 2, title: 'Kitchen leak fix' },
            },
        ],
        'recent-completed': [
            {
                id: 99,
                status: 'completed',
                scheduled_at: new Date(Date.now() - 7 * 86_400_000).toISOString(),
                price: 220,
                company: { id: 12, name: 'Sparkle Cleaners', logo_url: null },
                listing: { id: 3, title: 'Deep clean' },
            },
        ],
        'pending-reviews': [
            {
                id: 99,
                status: 'completed',
                scheduled_at: new Date(Date.now() - 7 * 86_400_000).toISOString(),
                price: 220,
                company: { id: 12, name: 'Sparkle Cleaners', logo_url: null },
                listing: { id: 3, title: 'Deep clean' },
            },
        ],
        'outstanding-invoices': [
            {
                id: 501,
                number: 'INV-2026-0042',
                total: 180,
                status: 'issued',
                due_at: new Date(Date.now() + 5 * 86_400_000).toISOString(),
                company: { id: 10, name: 'Green Thumb Co', logo_url: null },
            },
        ],
        'recent-ai-chats': [
            {
                id: 900,
                updated_at: new Date(Date.now() - 3600_000).toISOString(),
                preview: 'I need someone to fix a leak under my kitchen sink.',
            },
            {
                id: 901,
                updated_at: new Date(Date.now() - 7200_000).toISOString(),
                preview: 'Looking for monthly lawn care.',
            },
        ],
        stats: { upcoming: 2, completed: 18, pending_reviews: 1, outstanding_total: 180, spend_ytd: 2340 },
    },

    'client-appointments': {
        user: {
            id: 1,
            first_name: 'Abraham',
            last_name: 'Carreola',
            email: 'abraham@example.com',
            is_contractor: false,
            active_profile: 'client',
        },
        active: [
            {
                id: 101,
                status: 'scheduled',
                scheduled_at: new Date(Date.now() + 86_400_000).toISOString(),
                price: 180,
                company: { id: 10, name: 'Green Thumb Co', logo_url: null },
                listing: { id: 1, title: 'Lawn mowing' },
            },
            {
                id: 102,
                status: 'on_route',
                scheduled_at: new Date().toISOString(),
                price: 320,
                company: { id: 11, name: 'Aqua Plumbing', logo_url: null },
                listing: { id: 2, title: 'Kitchen leak fix' },
            },
        ],
        completed: times(6, (i) => ({
            id: 200 + i,
            status: 'completed',
            scheduled_at: new Date(Date.now() - (i + 2) * 86_400_000).toISOString(),
            price: 150 + i * 30,
            rating: i % 2 === 0 ? 5 : null,
            company: {
                id: 12 + i,
                name: [
                    'Sparkle Cleaners',
                    'Neighborhood Electric',
                    'Fix-it Pros',
                    'Cool Air HVAC',
                    'Top Roof',
                    'Handy Neighbor',
                ][i],
                logo_url: null,
            },
            listing: {
                id: i + 3,
                title: ['Deep clean', 'Outlet repair', 'Drywall patch', 'AC tune-up', 'Shingle repair', 'Odd jobs'][i],
            },
        })),
        cancelled: [],
        stats: { active: 2, completed: 6, cancelled: 0, total: 8, unreviewed: 3 },
    },

    'client-invoices': {
        user: {
            id: 1,
            first_name: 'Abraham',
            last_name: 'Carreola',
            email: 'abraham@example.com',
            is_contractor: false,
            active_profile: 'client',
        },
        invoices: [
            {
                id: 501,
                number: 'INV-2026-0042',
                status: 'issued',
                currency: 'USD',
                subtotal: 180,
                tax: 0,
                total: 180,
                notes: null,
                issued_at: new Date(Date.now() - 86_400_000).toISOString(),
                due_at: new Date(Date.now() + 5 * 86_400_000).toISOString(),
                paid_at: null,
                appointment_id: 101,
                company: { id: 10, name: 'Green Thumb Co', logo_url: null, brand_color: '#16a34a' },
            },
            {
                id: 502,
                number: 'INV-2026-0038',
                status: 'paid',
                currency: 'USD',
                subtotal: 320,
                tax: 0,
                total: 320,
                notes: null,
                issued_at: new Date(Date.now() - 14 * 86_400_000).toISOString(),
                due_at: null,
                paid_at: new Date(Date.now() - 12 * 86_400_000).toISOString(),
                appointment_id: 99,
                company: { id: 11, name: 'Aqua Plumbing', logo_url: null, brand_color: '#0ea5e9' },
            },
        ],
        summary: { outstanding_total: 180, paid_ytd: 1820, unpaid_count: 1, paid_count: 4 },
    },

    'client-reviews': {
        user: {
            id: 1,
            first_name: 'Abraham',
            last_name: 'Carreola',
            email: 'abraham@example.com',
            is_contractor: false,
            active_profile: 'client',
        },
        mine: [
            {
                id: 1,
                stars: 5,
                comment: 'Great job, arrived on time and fixed it in 30 minutes.',
                created_at: new Date(Date.now() - 3 * 86_400_000).toISOString(),
                company: { id: 11, name: 'Aqua Plumbing', logo_url: null },
            },
        ],
        pending: [
            {
                appointment_id: 200,
                service_title: 'Deep clean',
                completed_at: new Date(Date.now() - 2 * 86_400_000).toISOString(),
                company: { id: 12, name: 'Sparkle Cleaners', logo_url: null },
            },
        ],
        stats: { left: 1, pending: 1, avg_given: 5 },
    },

    'client-favorites': {
        user: {
            id: 1,
            first_name: 'Abraham',
            last_name: 'Carreola',
            email: 'abraham@example.com',
            is_contractor: false,
            active_profile: 'client',
        },
        favorites: [
            {
                id: 1,
                company: {
                    id: 11,
                    name: 'Aqua Plumbing',
                    logo_url: null,
                    brand_color: '#0ea5e9',
                    primary_specialty: 'plumber',
                },
                jobs_done: 3,
                saved_at: new Date(Date.now() - 30 * 86_400_000).toISOString(),
            },
        ],
        'recent-contractors': [
            { id: 10, name: 'Green Thumb Co', logo_url: null, primary_specialty: 'gardener', is_favorite: false },
            { id: 12, name: 'Sparkle Cleaners', logo_url: null, primary_specialty: 'cleaning', is_favorite: false },
        ],
    },

    'client-notifications': {
        user: {
            id: 1,
            first_name: 'Abraham',
            last_name: 'Carreola',
            email: 'abraham@example.com',
            is_contractor: false,
            active_profile: 'client',
        },
        notifications: [
            {
                id: 1,
                type: 'appointment.scheduled',
                message: 'Your appointment with Green Thumb Co is confirmed for tomorrow at 10am.',
                is_read: false,
                sent_at: new Date(Date.now() - 3600_000).toISOString(),
                notifiable_type: 'App\\Models\\Appointment',
                notifiable_id: 101,
            },
            {
                id: 2,
                type: 'invoice.issued',
                message: 'Aqua Plumbing sent you an invoice for $320.',
                is_read: false,
                sent_at: new Date(Date.now() - 2 * 86_400_000).toISOString(),
                notifiable_type: 'App\\Models\\Invoice',
                notifiable_id: 502,
            },
            {
                id: 3,
                type: 'message.received',
                message: 'New message from Green Thumb Co.',
                is_read: true,
                sent_at: new Date(Date.now() - 4 * 86_400_000).toISOString(),
                notifiable_type: 'App\\Models\\ChatThread',
                notifiable_id: 900,
            },
        ],
        stats: { unread: 2, total: 3 },
    },
};
