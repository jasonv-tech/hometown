import { times } from './times';

/** The pro portal pages, the second half, and the account page. */
export const moreProFixtures = {
    'contractor-quests': {
        progress: {
            level: 6,
            xp_total: 1420,
            xp_current_level: 420,
            xp_to_next_level: 600,
            primary_specialty: 'Lawn care',
        },
        quests: times(9, (i) => ({
            id: i + 1,
            status: ['in_progress', 'completed', 'locked'][i % 3],
            progress: [40, 100, 0][i % 3],
            quest_definition: {
                title: [
                    'First 10 jobs',
                    'Perfect streak',
                    'Rainy-day hero',
                    'Night owl',
                    'Invoice ninja',
                    'Referral runner',
                    'Five-star streak',
                    'Onboarding star',
                    'Season veteran',
                ][i],
                description: 'Complete the objective to earn XP and unlock perks.',
                xp_value: 50 + i * 25,
                difficulty: ['easy', 'medium', 'hard'][i % 3],
            },
        })),
        badges: times(4, (i) => ({
            id: i + 1,
            name: ['Gold Hammer', 'Quick Turn', 'Top Rated', 'Mentor'][i],
        })),
        stats: { total_quests: 9, completed_quests: 3, in_progress_quests: 3, total_badges: 4 },
    },

    'contractor-calendar': {
        availability: {
            global: { work_days: [1, 2, 3, 4, 5], slots: [{ start: '09:00', end: '17:00' }] },
            dates: [
                { id: 1, date: new Date(Date.now() + 86_400_000).toISOString().slice(0, 10), is_active: true },
                { id: 2, date: new Date(Date.now() + 2 * 86_400_000).toISOString().slice(0, 10), is_active: false },
            ],
        },
    },

    'contractor-messages': {
        threads: times(5, (i) => ({
            id: i + 1,
            client: {
                id: i + 1,
                first_name: 'Client',
                last_name: `#${String(i + 1)}`,
                email: `c${String(i + 1)}@demo.test`,
            },
            appointment: { id: i + 10, status: 'scheduled', listing: { title: 'Lawn service' } },
            last_message: {
                body: 'Thanks, see you tomorrow!',
                created_at: new Date(Date.now() - i * 3600_000).toISOString(),
            },
            unread_count: i === 0 ? 2 : 0,
        })),
    },

    'daily-briefing': {
        stats: { scheduled: 3, in_progress: 1, completed_today: 2, avg_rating: 4.8 },
        'upcoming-appointments': [
            {
                id: 1,
                scheduled_at: new Date(Date.now() + 3 * 3600_000).toISOString(),
                status: 'scheduled',
                user: { first_name: 'Sarah', last_name: 'Kim' },
                listing: { title: 'Lawn service' },
            },
            {
                id: 2,
                scheduled_at: new Date(Date.now() + 6 * 3600_000).toISOString(),
                status: 'scheduled',
                user: { first_name: 'Marco', last_name: 'López' },
                listing: { title: 'Hedge trim' },
            },
        ],
        progress: { level: 6, xp_current_level: 420, xp_to_next_level: 600 },
        'active-quests': [{ id: 1, progress: 60, quest_definition: { title: 'Complete 10 jobs', xp_value: 200 } }],
    },

    'account-manager': {
        skills: [{ id: 1, name: 'Lawn care', years_of_experience: 8 }],
        equipment: [{ id: 1, name: 'Zero-turn mower', type: 'Vehicle', condition: 'excellent' }],
    },
};
