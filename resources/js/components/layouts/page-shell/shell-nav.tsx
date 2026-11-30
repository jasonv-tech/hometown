import {
    IconBriefcase2 as Briefcase,
    IconChecklist as CheckSquare,
    IconFileText as FileText,
    IconTarget as Target,
    IconUserPlus as UserPlus,
    IconUsers as Users,
} from '@/components/icons';
import type { SetupItem } from '@/components/shared/SidebarSetupProgress';
import type { Crumb } from '@/components/ui/Breadcrumbs';
import type { CommandItem } from '@/components/ui/CommandPalette';
import type { NavGroup, NavItem } from '../PageShell.types';
import type { ProfileContext } from '@/types/user';

export type Portal = 'contractor' | 'client' | 'developer';

/** The portal a page belongs to, from its name and then its home link; it sets the accent of the whole page. */
export function portalOf(currentPage: string, homeHref: string): Portal | null {
    if (currentPage.startsWith('contractor-') || currentPage === 'daily-briefing') return 'contractor';
    if (currentPage === 'developer' || currentPage.startsWith('developer-')) return 'developer';
    if (currentPage.startsWith('client-') || homeHref.startsWith('/portal/client')) return 'client';
    if (homeHref.startsWith('/portal/developer')) return 'developer';
    if (homeHref.startsWith('/portal/contractor')) return 'contractor';
    return null;
}

/** The menu entry a page lights up: a detail page lights its list, contractor-quote-detail lights contractor-quotes. */
export function navPlaceOf(
    navGroups: NavGroup[],
    currentPage: string,
): { page: string; place: { group: string; item: NavItem } | null } {
    const pages = navGroups.flatMap((g) => g.items.map((i) => i.page));
    const page =
        [currentPage, currentPage.replace(/-detail$/, 's'), currentPage.replace(/-detail$/, '')].find((p) =>
            pages.includes(p),
        ) ?? currentPage;
    for (const group of navGroups) {
        const item = group.items.find((i) => i.page === page);
        if (item !== undefined) return { page, place: { group: group.label, item } };
    }
    return { page, place: null };
}

/** A trail the page passed, rooted once: a first crumb that already names the home is replaced by the root. */
function rooted(root: Crumb, breadcrumbs: Crumb[], homeHref: string): Crumb[] {
    const [first, ...rest] = breadcrumbs;
    if (first === undefined) return [];
    const isRoot = first.href === homeHref || first.label === 'Portal' || first.label === 'Dashboard';
    return isRoot ? [root, ...rest] : [root, first, ...rest];
}

/** One root for every breadcrumb trail, and one for the pages in the menu that did not pass their own. */
export function crumbsOf(args: {
    breadcrumbs: Crumb[] | undefined;
    homeHref: string;
    currentPage: string;
    nav: ReturnType<typeof navPlaceOf>;
}): Crumb[] {
    const { breadcrumbs = [], homeHref, currentPage, nav } = args;
    if (nav.place?.item.href === homeHref) return [];
    const root = { label: homeHref.startsWith('/portal/client') ? 'Home' : 'Dashboard', href: homeHref };
    if (breadcrumbs.length > 0) return rooted(root, breadcrumbs, homeHref);
    return nav.place !== null && nav.page === currentPage ? [root, { label: nav.place.item.label }] : [];
}

const CLIENT_SETUP: SetupItem[] = [
    { key: 'profile', label: 'Complete your profile', done: false, href: '/portal/client/account?focus=profile' },
    { key: 'address', label: 'Add a service address', done: false, href: '/portal/client/account?focus=address' },
    { key: 'first-service', label: 'Book your first appointment', done: false, href: '/portal/chat?new=1' },
    { key: 'first-review', label: 'Review your first appointment', done: false, href: '/portal/client/reviews' },
];

const PRO_SETUP: SetupItem[] = [
    { key: 'profile', label: 'Complete your profile', done: false, href: '/portal/account?focus=profile' },
    {
        key: 'company-profile',
        label: 'Complete your business profile',
        done: false,
        href: '/portal/account?focus=company',
    },
    { key: 'services', label: 'Add your services', done: false, href: '/portal/account?focus=services' },
    {
        key: 'invite-customer',
        label: 'Invite your first customer',
        done: false,
        href: '/portal/contractor/invites?new=1',
    },
    { key: 'first-job', label: 'Schedule your first job', done: false, href: '/portal/contractor/quick-schedule' },
    {
        key: 'first-review',
        label: 'Ask for your first review',
        done: false,
        href: '/portal/contractor/reviews?request=1',
    },
];

const isSetupItem = (value: unknown): value is SetupItem =>
    typeof value === 'object' &&
    value !== null &&
    typeof (value as Record<string, unknown>)['key'] === 'string' &&
    typeof (value as Record<string, unknown>)['label'] === 'string' &&
    typeof (value as Record<string, unknown>)['done'] === 'boolean';

/** The items of a setup payload, or null when it holds none in the shape the panel draws. */
function parsedSetup(raw: string): SetupItem[] | null {
    try {
        const parsed: unknown = JSON.parse(raw);
        const items: unknown =
            typeof parsed === 'object' && parsed !== null ? (parsed as Record<string, unknown>)['items'] : null;
        return Array.isArray(items) && items.length > 0 && items.every(isSetupItem) ? items : null;
    } catch {
        return null;
    }
}

/**
 * The profile context the server rendered into data-profile-context (InjectProfileContext), for the pages that do
 * not pass one: the generic portal entry's store, Developer and calculator.
 */
export function renderedProfileContext(): ProfileContext | null {
    const raw = typeof document === 'undefined' ? undefined : document.getElementById('web-app')?.dataset['profileContext'];
    if (raw === undefined || raw === '' || raw === 'null') return null;
    try {
        const parsed: unknown = JSON.parse(raw);
        return typeof parsed === 'object' && parsed !== null ? (parsed as ProfileContext) : null;
    } catch {
        return null;
    }
}

/**
 * The setup checklist the server rendered into data-setup-progress (InjectProfileContext), or the portal's default
 * steps when it is missing or unreadable, so the panel is never empty.
 */
export function setupItemsOf(homeHref: string): SetupItem[] {
    const fallback = homeHref.startsWith('/portal/client') ? CLIENT_SETUP : PRO_SETUP;
    const raw =
        typeof document === 'undefined' ? undefined : document.getElementById('web-app')?.dataset['setupProgress'];
    const items = raw === undefined || raw === '' || raw === 'null' ? null : parsedSetup(raw);
    return items ?? fallback;
}

const go = (href: string) => (): void => {
    window.location.href = href;
};

/** The CRM's shortcuts: they belong to the pro's portal only, never to a customer's or a developer's. */
const CRM_ACTIONS: CommandItem[] = [
    {
        id: 'action-schedule-job',
        label: 'Schedule a job',
        group: 'Actions',
        icon: <Briefcase className="h-4 w-4" />,
        onSelect: go('/portal/contractor/quick-schedule'),
        keywords: ['book', 'new job', 'appointment'],
    },
    {
        id: 'action-new-quote',
        label: 'New quote',
        group: 'Actions',
        icon: <FileText className="h-4 w-4" />,
        onSelect: go('/portal/contractor/quotes?new=1'),
        keywords: ['create', 'estimate'],
    },
    {
        id: 'action-new-task',
        label: 'New task',
        group: 'Actions',
        icon: <CheckSquare className="h-4 w-4" />,
        onSelect: go('/portal/contractor/tasks?new=1'),
        keywords: ['todo', 'followup'],
    },
    {
        id: 'action-new-lead',
        label: 'New lead',
        group: 'Actions',
        icon: <Target className="h-4 w-4" />,
        onSelect: go('/portal/contractor/leads?new=1'),
        keywords: ['prospect', 'pipeline'],
    },
    {
        id: 'action-new-customer',
        label: 'New customer',
        group: 'Actions',
        icon: <Users className="h-4 w-4" />,
        onSelect: go('/portal/contractor/customers?new=1'),
        keywords: ['add', 'contact'],
    },
    {
        id: 'action-invite-customer',
        label: 'Invite a customer',
        group: 'Actions',
        icon: <UserPlus className="h-4 w-4" />,
        onSelect: go('/portal/contractor/invites?new=1'),
        keywords: ['send', 'link', 'client'],
    },
];

/** What the search palette offers: every page of the menu, the CRM's shortcuts in the pro's portal, and the page's own. */
export function commandsOf(navGroups: NavGroup[], portal: Portal | null, pageCommands: CommandItem[]): CommandItem[] {
    return [
        ...navGroups.flatMap((group) =>
            group.items.map((item) => ({
                id: `nav-${item.page}`,
                label: item.label,
                group: 'Navigate',
                icon: <item.icon className="h-4 w-4" />,
                onSelect: go(item.href),
            })),
        ),
        ...(portal === 'contractor' ? CRM_ACTIONS : []),
        ...pageCommands,
    ];
}
