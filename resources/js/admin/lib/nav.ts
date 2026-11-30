import type { LucideIcon } from 'lucide-react';
import {
    BarChart3,
    Calculator,
    ClipboardCheck,
    Code,
    ListPlus,
    Share2,
    Store,
    Webhook,
    LayoutDashboard,
    PhoneCall,
    Calendar,
    CalendarDays,
    LifeBuoy,
    MessageSquare,
    FolderOpen,
    Users,
    UserCheck,
    Clock,
    ListChecks,
    MapPin,
    ShieldCheck,
    KeyRound,
    Star,
    Activity,
    BellRing,
    Settings,
    BookOpen,
    HardHat,
    Kanban,
    CheckSquare,
    Brain,
    Mails,
    BadgeCheck,
    HelpCircle,
} from 'lucide-react';

export interface NavItem {
    label: string;
    href: string;
    icon: LucideIcon;
    badge?: string;
    hotkey?: string;
    /**
     * Permission slug required to see this item. If unset, the item shows
     * for every back-office user. The Shell filters items based on the
     * current user's `permissions` shared prop (Inertia).
     */
    permission?: string;
}

export interface NavSection {
    label: string;
    items: NavItem[];
}

export const navSections: NavSection[] = [
    {
        label: 'Operations',
        items: [
            { label: 'Dashboard', href: '/dashboard/v2', icon: LayoutDashboard },
            { label: 'New call', href: '/dashboard/v2/calls/new', icon: PhoneCall, hotkey: 'N' },
            { label: 'Call drafts', href: '/dashboard/v2/calls/drafts', icon: FolderOpen },
            { label: 'Appointments', href: '/dashboard/v2/appointments', icon: Calendar },
            { label: 'Past-due jobs', href: '/dashboard/v2/past-due-jobs', icon: ClipboardCheck },
            { label: 'Calendar', href: '/dashboard/v2/calendar', icon: CalendarDays },
            { label: 'Support', href: '/dashboard/v2/support', icon: LifeBuoy },
            { label: 'App feedback', href: '/dashboard/v2/feedback', icon: MessageSquare },
            { label: 'Numbers', href: '/dashboard/v2/numbers', icon: BarChart3 },
        ],
    },
    {
        label: 'Network',
        items: [
            { label: 'Contractors', href: '/dashboard/v2/contractors', icon: HardHat },
            {
                label: 'Pending approvals',
                href: '/dashboard/v2/pending-contractors',
                icon: UserCheck,
                permission: 'contractors.approve',
            },
            {
                label: 'Verifications',
                href: '/dashboard/v2/verifications',
                icon: BadgeCheck,
                permission: 'contractors.approve',
            },
            { label: 'Rate approvals', href: '/dashboard/v2/rates', icon: Calculator, permission: 'rates.approve' },
            { label: 'Contractor calendar', href: '/dashboard/v2/contractor-calendar', icon: Clock },
            { label: 'Listings', href: '/dashboard/v2/listings', icon: ListChecks },
            { label: 'Users', href: '/dashboard/v2/users', icon: Users },
            { label: 'Customer addresses', href: '/dashboard/v2/client-addresses', icon: MapPin },
        ],
    },
    {
        label: 'CRM',
        items: [
            { label: 'Pipeline', href: '/dashboard/v2/pipeline', icon: Kanban },
            { label: 'Tasks', href: '/dashboard/v2/tasks', icon: CheckSquare },
        ],
    },
    {
        label: 'Platform',
        items: [
            { label: 'AI health', href: '/dashboard/v2/ai-health', icon: Brain },
            { label: 'Estimate API', href: '/dashboard/v2/platform', icon: Webhook, permission: 'platform.manage' },
            { label: 'Free period emails', href: '/dashboard/v2/offer-notices', icon: Mails },
            { label: 'When the giveaway ends', href: '/dashboard/v2/offer-notices/cutover', icon: Users },
            { label: 'Store', href: '/dashboard/v2/store', icon: Store },
            { label: 'Developers', href: '/dashboard/v2/developers', icon: Code },
            { label: 'Referrals', href: '/dashboard/v2/referrals', icon: Share2 },
            { label: 'Service requests', href: '/dashboard/v2/service-requests', icon: ListPlus },
            { label: 'Admins', href: '/dashboard/v2/admins', icon: ShieldCheck, permission: 'admins.view' },
            { label: 'Roles', href: '/dashboard/v2/roles', icon: KeyRound, permission: 'permissions.manage' },
            { label: 'Services', href: '/dashboard/v2/services', icon: Star },
            { label: 'Activities', href: '/dashboard/v2/activities', icon: Activity },
            { label: 'Notifications', href: '/dashboard/v2/notifications', icon: BellRing },
            { label: 'Settings', href: '/dashboard/v2/settings', icon: Settings, permission: 'system.settings' },
            { label: 'Guide', href: '/dashboard/v2/guide', icon: BookOpen },
            { label: 'Help articles', href: '/dashboard/v2/help', icon: HelpCircle },
        ],
    },
];

/**
 * Trim navSections down to the subset of items the user can actually
 * reach. Sections with zero visible items are dropped entirely so the
 * sidebar doesn't show empty headers.
 */
export function visibleNav(permissions: readonly string[] | null | undefined, isSuperAdmin = false): NavSection[] {
    if (isSuperAdmin) return navSections;
    const owned = new Set(permissions ?? []);
    return navSections
        .map((s) => ({
            label: s.label,
            items: s.items.filter((item) => !item.permission || owned.has(item.permission)),
        }))
        .filter((s) => s.items.length > 0);
}
