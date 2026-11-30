import type { LucideIcon } from 'lucide-react';
import { MessageCircle, Calendar, Trophy, Settings, Shield, User } from 'lucide-react';

// Types

export const ROLE_CLIENT = 'client' as const;
export const ROLE_CONTRACTOR = 'contractor' as const;
export type GuideRole = typeof ROLE_CLIENT | typeof ROLE_CONTRACTOR;

export const STORAGE_KEY = 'wf_platform_guide_v2';

export interface NavTopic {
    id: string;
    label: string;
}

export interface QuickStartItem {
    key: string;
    title: string;
    detail: string;
    href: string;
    requiresAuth: boolean;
}

export interface TourStep {
    id: string;
    title: string;
    body: string;
    targetId: string;
}

export interface StatusDefinition {
    label: string;
    description: string;
    wide?: boolean;
}

export interface OverviewCard {
    icon: LucideIcon;
    iconColor: string;
    title: string;
    description: string;
    linkLabel: (loggedIn: boolean) => string;
    href: (loggedIn: boolean, role: GuideRole) => string;
}

export interface GettingStartedStep {
    num: number;
    icon: LucideIcon;
    iconColor: string;
    title: string;
    body: string;
    href: (loggedIn: boolean) => string;
    hrefLabel: (loggedIn: boolean) => string;
}

// Navigation topics (sidebar)

/**
 * The index in the order the page shows its sections (PlatformGuidePage, then the
 * role's own in GuideSections): "Booking by chat" was eighth here and fourth there.
 */
const CONTRACTOR_NAV: NavTopic[] = [
    { id: 'overview', label: 'Overview' },
    { id: 'getting_started', label: 'Getting started' },
    { id: 'quickstart', label: 'Quick checklist' },
    { id: 'tracking', label: 'Tracking and messages' },
    { id: 'statuses', label: 'Appointment statuses' },
    { id: 'gamification', label: 'Quests and XP' },
    { id: 'account', label: 'Account and profile' },
    { id: 'support', label: 'Help and support' },
    { id: 'contractor_onboarding', label: 'Setting up as a pro' },
    { id: 'receiving_jobs', label: 'How you get jobs' },
    { id: 'contractor_daily', label: 'Daily brief' },
    { id: 'contractor_projects', label: 'Jobs' },
    { id: 'contractor_calendar', label: 'Calendar and availability' },
];

const CLIENT_NAV: NavTopic[] = [
    { id: 'overview', label: 'Overview' },
    { id: 'getting_started', label: 'Getting started' },
    { id: 'quickstart', label: 'Quick checklist' },
    { id: 'booking', label: 'Booking by chat' },
    { id: 'tracking', label: 'Tracking and messages' },
    { id: 'statuses', label: 'Appointment statuses' },
    { id: 'account', label: 'Account and profile' },
    { id: 'support', label: 'Help and support' },
    { id: 'client_appointments', label: 'Your appointments' },
    { id: 'client_tips', label: 'Tips' },
];

export function getNavTopics(role: GuideRole): NavTopic[] {
    return role === ROLE_CONTRACTOR ? CONTRACTOR_NAV : CLIENT_NAV;
}

// Overview cards

export const OVERVIEW_CARDS: OverviewCard[] = [
    {
        icon: MessageCircle,
        iconColor: 'text-foreground',
        title: 'Chat',
        description:
            'Customers tell Homie what they need. Homie gives a price range and a pro’s open times, and books the job.',
        linkLabel: (loggedIn) => (loggedIn ? 'Open Chat' : 'Sign in to chat'),
        href: (loggedIn) => (loggedIn ? '/portal/chat' : '/login'),
    },
    {
        icon: Calendar,
        iconColor: 'text-foreground',
        title: 'Appointments and jobs',
        description: 'Each job has its time, its messages and where it stands.',
        linkLabel: (loggedIn) => (loggedIn ? 'Open list' : 'Sign in'),
        href: (loggedIn, role) =>
            loggedIn
                ? role === ROLE_CONTRACTOR
                    ? '/portal/contractor/projects'
                    : '/portal/client/appointments'
                : '/login',
    },
    {
        icon: Trophy,
        iconColor: 'text-foreground',
        title: 'Quests and XP',
        description: 'Pros earn XP and badges for finishing quests, and climb in rank.',
        linkLabel: (loggedIn) => (loggedIn ? 'Open Quests' : 'Sign in'),
        href: (loggedIn) => (loggedIn ? '/portal/contractor/quests' : '/login'),
    },
];

// Getting started steps

export const GETTING_STARTED_STEPS: GettingStartedStep[] = [
    {
        num: 1,
        icon: User,
        iconColor: 'text-foreground',
        title: 'Create your account',
        body: 'Choose whether you are hiring or offering a service, then create your sign-in. A pro sets up the business right after.',
        href: () => '/register',
        hrefLabel: () => 'Create an account',
    },
    {
        num: 2,
        icon: Shield,
        iconColor: 'text-foreground',
        title: 'Sign in',
        body: 'Use your email and password, or Google. Customers land on their home page; a pro who has not finished setting up goes back to setup.',
        href: () => '/login',
        hrefLabel: () => 'Sign in',
    },
    {
        num: 3,
        icon: Settings,
        iconColor: 'text-foreground',
        title: 'Keep your details current',
        body: 'Your phone and email are how pros and customers reach you. A pro can also list skills and equipment in Account.',
        href: (loggedIn) => (loggedIn ? '/portal/account' : '/login'),
        hrefLabel: (loggedIn) => (loggedIn ? 'Your account' : 'Sign in'),
    },
];

// Appointment statuses

/** Each status an appointment can have, as the pages name them (AppointmentStatus::label). */
export const APPOINTMENT_STATUSES: StatusDefinition[] = [
    {
        label: 'Pending',
        description: 'A request waiting for the pro to confirm it, and to give it a time if it has none.',
    },
    { label: 'Scheduled', description: 'Booked for a set day and time.' },
    {
        label: 'Rescheduled',
        description: 'Moved to a new day or time, on older bookings. A job moved now reads Scheduled.',
    },
    { label: 'On the way', description: 'The pro is heading to you.' },
    { label: 'Arrived', description: 'The pro is there.' },
    { label: 'In progress', description: 'The work is under way.' },
    { label: 'Completed', description: 'The work is done.' },
    {
        label: 'Cancelled',
        description: 'Called off. A visit taken off the calendar because it didn’t happen reads “Didn’t happen”.',
    },
    { label: 'Declined', description: 'It won’t go ahead. Homie can find you another pro.' },
];

// Section definitions (keyed data for each section rendered in main content)

// Account FAQ items

export const ACCOUNT_FAQ = [
    {
        question: 'Change your name, email or phone',
        answer: 'Open Account and edit your details. They are how pros and customers reach you.',
    },
    {
        question: 'Change your password',
        answer: 'Open Account and use the password section.',
    },
    {
        question: 'Pros: skills and equipment',
        answer: 'List the work you do and the equipment you have in Account, so your profile says what you can take on.',
    },
];

// Client tips FAQ

export const CLIENT_TIPS_FAQ = [
    {
        question: "I can't see my appointment",
        answer: 'Check that you are signed in with the account that booked it. If you have not booked yet, start in Chat.',
    },
    {
        question: 'The status is not changing',
        answer: 'Your pro updates it as the job moves along. Until then you see the last update. You can message them from the appointment.',
    },
    {
        question: 'I need help',
        answer: 'Write to us from Contact, or open a ticket in Support.',
        links: [
            { label: 'Contact', href: '/contact' },
            { label: 'Support', href: '/support' },
        ],
    },
];

// Booking tips (client)

export const BOOKING_WHAT_TO_INCLUDE = [
    'What needs doing',
    'The address, or at least the ZIP code',
    'The days and times that suit you',
    'A photo, if you have one, and anything the pro should know',
];

export const BOOKING_EXAMPLE_MESSAGE =
    '"My kitchen faucet leaks. I’m in Biloxi, 39531, and I’m home tomorrow from 2 to 6 PM."';

// Contractor onboarding lists

export const ONBOARDING_SETUP_ITEMS = [
    'Your name and business',
    'Where you work',
    'Your goals',
    'Your trade and the work you do',
    'The days and hours you work',
    'Your equipment and vehicles',
    'Your hourly rate',
];

export const ONBOARDING_TIPS = [
    'Pick every kind of work you do, and only those',
    'Set hours you can keep',
    'List the equipment you own',
    'Start with the rate you charge today; you can change it later',
];

// Contractor "receive more jobs" tips

export const RECEIVE_MORE_JOBS_TIPS = [
    'Get verified: upload your ID in Verification',
    'Keep your hours current on your Calendar',
    'Share your booking page with your customers',
    'Close each job when it is done, so customers can rate it',
];

// Daily brief items

export const DAILY_BRIEF_TASKS = [
    'Look over today’s jobs',
    'Check your hours for the week',
    'Pick one to three quests to work on',
];
