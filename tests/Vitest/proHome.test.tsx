import React from 'react';
import { describe, it, expect, afterEach, vi } from 'vitest';
import { render, screen, cleanup } from '@testing-library/react';

vi.mock('@/components/layouts/PageShell', () => ({
    PageShell: ({ children }: { children: React.ReactNode }) => <div>{children}</div>,
}));
vi.mock('@/web/components/shared/AiAssistantBar', () => ({ AiAssistantBar: () => null }));
vi.mock('@/components/dashboard/useDashboardAiSummary', () => ({ useDashboardAiSummary: () => null }));

import ContractorDashboardV2 from '@/web/pages/v2/ContractorDashboard';

function mount(data: Record<string, unknown>) {
    document.body.innerHTML = '';
    const root = document.createElement('div');
    root.id = 'web-app';
    for (const [key, value] of Object.entries(data)) root.dataset[key] = JSON.stringify(value);
    document.body.appendChild(root);
    return render(<ContractorDashboardV2 user={null} profileContext={null} />, { container: root });
}

describe('the pro’s home page', () => {
    afterEach(cleanup);

    // It read XP numbers the server never sends, and showed every pro "Level 1, Beginner, 100 XP to Level 2"
    // beside the daily brief's "Initiate, 450 XP to Apprentice".
    it('shows the rank the daily brief shows', () => {
        mount({
            rankSummary: { tier: 'initiate', level: 1, total_xp: 50, next_tier: 'apprentice', min_xp_for_next: 500 },
            setupProgress: [
                { key: 'profile', label: 'Finish your profile', done: false, href: '/portal/contractor/account' },
            ],
        });

        expect(screen.getByText('Initiate')).toBeTruthy();
        expect(screen.getByText('to Apprentice', { exact: false }).textContent).toBe('450 XP to Apprentice');
        expect(screen.queryByText('Beginner')).toBeNull();
    });

    // A job finished with only an estimate counted $0 and pulled the average down to $0.
    it('says which finished jobs have no price yet, and does not average them in', () => {
        mount({ stats: { totalEarnings: 35000, avgJobValue: 35000, unpricedJobs: 1 } });

        expect(screen.getByRole('link', { name: '1 finished job has no price yet' }).getAttribute('href')).toBe(
            '/portal/contractor/projects?status=completed',
        );
        // The work done and the average of the one job that has a price.
        expect(screen.getAllByText('$350')).toHaveLength(2);

        cleanup();
        mount({ stats: { totalEarnings: 0, avgJobValue: null, unpricedJobs: 2 } });
        expect(screen.getByText('Not set')).toBeTruthy();
        expect(screen.getByRole('link', { name: '2 finished jobs have no price yet' })).toBeTruthy();

        // An average is said in whole dollars.
        cleanup();
        mount({ stats: { totalEarnings: 1544500, avgJobValue: 39602 } });
        expect(screen.getByText('$396')).toBeTruthy();
        expect(screen.queryByText('$396.02')).toBeNull();
    });

    // At 1 PM, "Next: Mon 11:00 AM" named a job two hours gone that nobody had closed.
    it('names as next the job still to come, not one from earlier today', () => {
        mount({
            upcomingAppointments: [
                {
                    id: 1,
                    scheduled_at: '2026-09-28T16:00:00Z',
                    status: 'scheduled',
                    title: 'Fence repair',
                    customer: 'Test Client',
                    earlier_today: true,
                },
                {
                    id: 2,
                    scheduled_at: '2026-09-29T15:00:00Z',
                    status: 'scheduled',
                    title: 'Faucet repair',
                    customer: 'Test Client',
                    earlier_today: false,
                },
            ],
            stats: { activeProjects: 2 },
        });

        expect(screen.getByText(/^Next: /).textContent).toBe('Next: Tue 10:00 AM');
        expect(screen.getByText(/Earlier today, 11:00 AM/)).toBeTruthy();
    });
});

// Today's schedule, with a job from earlier still to close.
describe('the pro’s home page, today', () => {
    afterEach(cleanup);

    // At 2 PM the greeting said "Nothing on the schedule today" and Today read "Open", beside Homie's "1 job on today's schedule".
    it('counts a job from earlier today still to close on today’s schedule, and says it waits to be closed', () => {
        mount({
            upcomingAppointments: [],
            pastDueAppointments: [
                {
                    id: 3,
                    scheduled_at: '2026-09-28T16:00:00Z',
                    status: 'scheduled',
                    title: 'Fence repair',
                    customer: 'Ana',
                    earlier_today: true,
                },
            ],
            stats: { todayJobs: 1, todayToClose: 1, pastDue: 1, todayAll: 2 },
        });

        // At 3:45 PM "1 job on the schedule today" read as work still to do.
        expect(screen.getByText(/waiting to be closed/).textContent).toBe('Your 11:00 AM job is waiting to be closed.');
        // The calendar's Today is the whole day, as the calendar page, End of day and the panel count it:
        // the 8:00 job done this morning too. It read "1 job" beside a calendar with two.
        expect(screen.getByLabelText(/^Today, /).getAttribute('aria-label')).toBe('Today, 2 jobs');

        // Started is under way, not still ahead: the pro read that the job they were on was still to begin.
        cleanup();
        mount({ upcomingAppointments: [], stats: { todayJobs: 4, todayToClose: 1, todayUnderWay: 1 } });
        expect(screen.getByText(/still ahead today/).textContent).toBe(
            'You have 1 job under way, 2 still ahead today and 1 from earlier today to close.',
        );
        cleanup();
        mount({ upcomingAppointments: [], stats: { todayJobs: 1, todayUnderWay: 1 } });
        expect(screen.getByText(/under way/).textContent).toBe('You have 1 job under way.');
        // With a job under way, today's to close are still said.
        cleanup();
        mount({ upcomingAppointments: [], stats: { todayJobs: 3, todayUnderWay: 1, todayToClose: 2 } });
        expect(screen.getByText(/under way/).textContent).toBe(
            'You have 1 job under way and 2 from earlier today to close.',
        );

        cleanup();
        mount({ upcomingAppointments: [], stats: { todayJobs: 3, todayToClose: 1 } });
        // Still ahead, and the one to close: the calendar's Today counts all 3.
        expect(screen.getByText(/still ahead today/).textContent).toBe(
            'You have 2 jobs still ahead today and 1 from earlier today to close.',
        );
    });
});

// What is coming and what is outstanding, as the home page counts them.
describe('the pro’s home page, later', () => {
    afterEach(cleanup);

    // At 1:45 PM, "Next: Mon 8:45 AM" named the job the pro had started that morning.
    it('names as next the job still to come, not one already under way', () => {
        mount({
            upcomingAppointments: [
                {
                    id: 1,
                    scheduled_at: '2026-09-28T13:45:00Z',
                    status: 'in_progress',
                    title: 'Fence repair',
                    customer: 'Ronald Rodriguez',
                    earlier_today: false,
                },
                {
                    id: 2,
                    scheduled_at: '2026-09-28T19:00:00Z',
                    status: 'scheduled',
                    title: 'Ceiling fan installation',
                    customer: 'Jessica Sanchez',
                    earlier_today: false,
                },
            ],
            stats: { activeProjects: 2 },
        });

        expect(screen.getByText(/^Next: /).textContent).toBe('Next: Mon 2:00 PM');
        expect(screen.getByText(/Under way, 8:45 AM/)).toBeTruthy();
        expect(screen.getByText('Today and coming up')).toBeTruthy();
    });

    // "Outstanding $1,000" and "Overdue $400" side by side read as $1,400 owed: overdue is part of it.
    it('gives what is overdue as part of what is outstanding', () => {
        mount({ stats: { outstandingTotal: 100000, overdueTotal: 40000 } });

        expect(screen.getByText('Outstanding')).toBeTruthy();
        expect(screen.getByText('Of that, overdue')).toBeTruthy();
        expect(screen.queryByText('Overdue')).toBeNull();
        // Right after Outstanding: under Collected, it read as part of what came in.
        const figures = screen
            .getAllByText(/^(Outstanding|Of that, overdue|Collected|Avg\. job value)$/)
            .map((label) => label.textContent);
        expect(figures).toEqual(['Outstanding', 'Of that, overdue', 'Collected', 'Avg. job value']);
    });

    // A new pro read the same three setup steps in Setup progress, Recommended actions and Quick start.
    it('lists the setup steps once, in Setup, and the tasks block points there', () => {
        mount({
            setupProgress: [
                {
                    key: 'company-profile',
                    label: 'Complete your business profile',
                    done: false,
                    href: '/portal/account?focus=company',
                },
                {
                    key: 'invite-customer',
                    label: 'Invite your first customer',
                    done: false,
                    href: '/portal/contractor/invites?new=1',
                },
                { key: 'profile', label: 'Complete your profile', done: true, href: '/portal/account' },
            ],
        });

        expect(screen.getAllByText('Invite your first customer')).toHaveLength(1);
        expect(screen.queryByText('Recommended actions')).toBeNull();
        expect(screen.getByRole('link', { name: '2 setup steps left' }).getAttribute('href')).toBe('#quick-start');
        // Right under the greeting, above the tiles still empty for a new pro: it sat last, under four of them.
        const quickStart = document.getElementById('quick-start');
        expect(quickStart).toBeTruthy();
        // One name for the steps: Setup, as the tasks block and the sidebar call them.
        expect(quickStart?.textContent).toContain('Setup');
        expect(quickStart?.textContent).not.toContain('Quick start');
        expect(
            (quickStart?.compareDocumentPosition(screen.getByText('Jobs ahead')) ?? 0) &
                Node.DOCUMENT_POSITION_FOLLOWING,
        ).toBeTruthy();
    });
});
