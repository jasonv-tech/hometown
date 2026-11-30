import {
    Briefcase,
    Calendar,
    ClipboardList,
    Headphones,
    LayoutDashboard,
    MessageSquare,
    Settings,
    Sun,
    Trophy,
    type LucideIcon,
} from 'lucide-react';

export interface NavItem {
    href: string;
    label: string;
    page: string;
    icon: LucideIcon;
}

export const clientNavItems: NavItem[] = [
    { href: '/portal/client', label: 'Dashboard', page: 'client-dashboard', icon: LayoutDashboard },
    { href: '/portal/client/appointments', label: 'Appointments', page: 'client-appointments', icon: ClipboardList },
    { href: '/portal/chat', label: 'Chats', page: 'chat-portal', icon: MessageSquare },
    { href: '/portal/support', label: 'Support', page: 'portal-support', icon: Headphones },
    { href: '/portal/account', label: 'Account', page: 'account-manager', icon: Settings },
];

export const contractorNavItems: NavItem[] = [
    { href: '/portal/contractor', label: 'Dashboard', page: 'contractor-dashboard', icon: LayoutDashboard },
    { href: '/portal/contractor/daily-briefing', label: 'Daily Brief', page: 'daily-briefing', icon: Sun },
    { href: '/portal/contractor/projects', label: 'Projects', page: 'contractor-projects', icon: Briefcase },
    { href: '/portal/chat', label: 'Chats', page: 'chat-portal', icon: MessageSquare },
    { href: '/portal/contractor/calendar', label: 'Calendar', page: 'contractor-calendar', icon: Calendar },
    { href: '/portal/contractor/quests', label: 'Quests', page: 'contractor-quests', icon: Trophy },
    { href: '/portal/support', label: 'Support', page: 'portal-support', icon: Headphones },
    { href: '/portal/account', label: 'Account', page: 'account-manager', icon: Settings },
];
