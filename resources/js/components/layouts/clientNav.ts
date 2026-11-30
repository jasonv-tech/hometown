import {
    IconLayoutDashboard,
    IconCalendarEvent,
    IconReceipt,
    IconStar,
    IconMessages,
    IconHeart,
    IconActivity,
    IconBell,
    IconShare2,
    IconFileText,
    IconSettings,
    IconHelpCircle,
} from '@/components/icons';
import type { NavGroup } from './PageShell.types';

/**
 * Client portal navigation, full surface area of the client portal exposed as first-class nav items so the dashboard
 * never has to expose secondary "QuickLinks" tiles for things that should just be in the sidebar. Mirror of
 * `contractorNav.ts`.
 */
export const clientNavGroups: NavGroup[] = [
    {
        label: 'Overview',
        items: [
            { label: 'Home', href: '/portal/client', page: 'client-dashboard', icon: IconLayoutDashboard },
            { label: 'Activity', href: '/portal/client/activity', page: 'client-activity', icon: IconActivity },
        ],
    },
    {
        label: 'Services',
        items: [
            {
                label: 'Appointments',
                href: '/portal/client/appointments',
                page: 'client-appointments',
                icon: IconCalendarEvent,
            },
            { label: 'Quotes', href: '/portal/client/quotes', page: 'client-quotes', icon: IconFileText },
            { label: 'Chat', href: '/portal/chat', page: 'client-chat', icon: IconMessages },
        ],
    },
    {
        label: 'Money',
        items: [{ label: 'Invoices', href: '/portal/client/invoices', page: 'client-invoices', icon: IconReceipt }],
    },
    {
        label: 'Community',
        items: [
            { label: 'Favorites', href: '/portal/client/favorites', page: 'client-favorites', icon: IconHeart },
            { label: 'Reviews', href: '/portal/client/reviews', page: 'client-reviews', icon: IconStar },
            { label: 'Referrals', href: '/portal/client/referrals', page: 'client-referrals', icon: IconShare2 },
            {
                label: 'Notifications',
                href: '/portal/client/notifications',
                page: 'client-notifications',
                icon: IconBell,
            },
        ],
    },
    {
        label: 'Settings',
        items: [
            { label: 'Account', href: '/portal/client/account', page: 'client-account', icon: IconSettings },
            { label: 'Support', href: '/portal/support', page: 'portal-support', icon: IconHelpCircle },
        ],
    },
];
