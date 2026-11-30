import {
    IconCalculator,
    IconCode,
    IconPlus,
    IconPuzzle,
    IconPlugConnected,
    IconLayoutDashboard,
    IconChartLine,
    IconBriefcase2,
    IconCalendarEvent,
    IconMessages,
    IconStar,
    IconReceipt,
    IconWallet,
    IconShare2,
    IconUsers,
    IconTrophy,
    IconSettings,
    IconTarget,
    IconFileText,
    IconChecklist,
    IconUserPlus,
    IconCreditCard,
    IconWorld,
    IconClipboardList,
    IconAward,
    IconBuildingStore,
    IconShieldCheck,
    IconHelpCircle,
    IconCalendar,
} from '@/components/icons';
import type { NavGroup } from './PageShell.types';

/**
 * The pro's portal menu. The shell reads it for the eyebrow, the breadcrumb and the active item. Extracted from
 * PageShell.tsx for reusability + the per-portal accent system. Mirror of `clientNav.ts` for the contractor side.
 */
export const contractorNavGroups: NavGroup[] = [
    {
        label: 'Overview',
        items: [
            { label: 'Dashboard', href: '/portal/contractor', page: 'contractor-dashboard', icon: IconLayoutDashboard },
            {
                label: 'Daily brief',
                href: '/portal/contractor/daily-briefing',
                page: 'daily-briefing',
                icon: IconClipboardList,
            },
            {
                label: 'Reports',
                href: '/portal/contractor/analytics',
                page: 'contractor-analytics',
                icon: IconChartLine,
            },
        ],
    },
    {
        label: 'Sales',
        items: [
            { label: 'Leads', href: '/portal/contractor/leads', page: 'contractor-leads', icon: IconTarget },
            { label: 'Quotes', href: '/portal/contractor/quotes', page: 'contractor-quotes', icon: IconFileText },
            { label: 'Invoices', href: '/portal/contractor/invoices', page: 'contractor-invoices', icon: IconReceipt },
            {
                label: 'Calculator',
                href: '/portal/contractor/calculator',
                page: 'contractor-calculator',
                icon: IconCalculator,
            },
        ],
    },
    {
        label: 'Work',
        items: [
            { label: 'Jobs', href: '/portal/contractor/projects', page: 'contractor-projects', icon: IconBriefcase2 },
            {
                label: 'Schedule a job',
                href: '/portal/contractor/quick-schedule',
                page: 'contractor-quick-schedule',
                icon: IconCalendar,
            },
            {
                label: 'Calendar',
                href: '/portal/contractor/calendar',
                page: 'contractor-calendar',
                icon: IconCalendarEvent,
            },
            { label: 'Tasks', href: '/portal/contractor/tasks', page: 'contractor-tasks', icon: IconChecklist },
            { label: 'Messages', href: '/portal/contractor/messages', page: 'contractor-messages', icon: IconMessages },
        ],
    },
    {
        label: 'Customers',
        items: [
            { label: 'Customers', href: '/portal/contractor/customers', page: 'contractor-customers', icon: IconUsers },
            { label: 'Invites', href: '/portal/contractor/invites', page: 'contractor-invites', icon: IconUserPlus },
            { label: 'Reviews', href: '/portal/contractor/reviews', page: 'contractor-reviews', icon: IconStar },
        ],
    },
    {
        label: 'Business',
        items: [
            { label: 'Earnings', href: '/portal/contractor/earnings', page: 'contractor-earnings', icon: IconWallet },
            {
                label: 'Payments',
                href: '/portal/contractor/payments',
                page: 'contractor-payments',
                icon: IconCreditCard,
            },
        ],
    },
    {
        label: 'Extend',
        items: [
            { label: 'Store', href: '/portal/contractor/store', page: 'contractor-store', icon: IconPuzzle },
            {
                label: 'Installed',
                href: '/portal/contractor/store/installed',
                page: 'contractor-store-installed',
                icon: IconPlugConnected,
            },
            { label: 'Developer', href: '/portal/contractor/developer', page: 'contractor-developer', icon: IconCode },
            {
                label: 'Add a service',
                href: '/portal/contractor/service-requests',
                page: 'contractor-service-request',
                icon: IconPlus,
            },
        ],
    },
    {
        label: 'Growth',
        items: [
            {
                label: 'Referrals',
                href: '/portal/contractor/referrals',
                page: 'contractor-referrals',
                icon: IconShare2,
            },
            { label: 'Network', href: '/portal/contractor/network', page: 'contractor-network', icon: IconWorld },
            { label: 'Quests', href: '/portal/contractor/quests', page: 'contractor-quests', icon: IconTrophy },
            {
                label: 'Leaderboard',
                href: '/portal/contractor/leaderboard',
                page: 'contractor-leaderboard',
                icon: IconAward,
            },
        ],
    },
    {
        label: 'Settings',
        items: [
            { label: 'Account', href: '/portal/account', page: 'account-manager', icon: IconSettings },
            {
                label: 'Public page',
                href: '/portal/contractor/public-profile',
                page: 'contractor-public-profile',
                icon: IconBuildingStore,
            },
            {
                label: 'Verification',
                href: '/portal/contractor/verification',
                page: 'contractor-verification',
                icon: IconShieldCheck,
            },
            { label: 'Support', href: '/portal/support', page: 'portal-support', icon: IconHelpCircle },
        ],
    },
];
