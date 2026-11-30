import { ROLE_CONTRACTOR, type GuideRole, type QuickStartItem, type TourStep } from './guide-sections';

/** A quick-start step: where it leads once signed in, and where before. */
interface Step extends Omit<QuickStartItem, 'href'> {
    portal: string;
    guest: string;
}

const PRO_STEPS: Step[] = [
    {
        key: 'contractor_register',
        title: 'Create your account',
        detail: 'Sign up as a pro, or sign in if you already have an account.',
        portal: '/portal/contractor',
        guest: '/register',
        requiresAuth: false,
    },
    {
        key: 'contractor_google',
        title: 'Optional: sign in with Google',
        detail: 'One tap next time, with no password to remember.',
        portal: '/auth/google',
        guest: '/auth/google',
        requiresAuth: false,
    },
    {
        key: 'contractor_onboarding',
        title: 'Finish setting up',
        detail: 'Pick your trade and the work you do, set your hourly rate, and upload your ID so our team can verify you.',
        portal: '/portal/contractor/onboarding',
        guest: '/login',
        requiresAuth: true,
    },
    {
        key: 'contractor_projects',
        title: 'Open Jobs',
        detail: 'See every job, message your customers, and move each job along as you go.',
        portal: '/portal/contractor/projects',
        guest: '/login',
        requiresAuth: true,
    },
    {
        key: 'contractor_calendar',
        title: 'Set your hours',
        detail: 'Homie books customers only into the days and hours on your Calendar.',
        portal: '/portal/contractor/calendar',
        guest: '/login',
        requiresAuth: true,
    },
    {
        key: 'contractor_quests',
        title: 'Earn XP with quests',
        detail: 'Finish quests to earn XP and badges and move up in rank.',
        portal: '/portal/contractor/quests',
        guest: '/login',
        requiresAuth: true,
    },
    {
        key: 'contractor_account',
        title: 'Keep your account current',
        detail: 'Your contact details, skills, equipment and password.',
        portal: '/portal/account',
        guest: '/login',
        requiresAuth: true,
    },
];

const CLIENT_STEPS: Step[] = [
    {
        key: 'client_register',
        title: 'Create your account',
        detail: 'Sign up to hire a pro, or sign in if you already have an account.',
        portal: '/portal/client',
        guest: '/register',
        requiresAuth: false,
    },
    {
        key: 'client_google',
        title: 'Optional: sign in with Google',
        detail: 'One tap next time, with no password to remember.',
        portal: '/auth/google',
        guest: '/auth/google',
        requiresAuth: false,
    },
    {
        key: 'client_ai_booking',
        title: 'Book by chat',
        detail: 'Tell Homie what you need, where, and when suits you.',
        portal: '/portal/chat',
        guest: '/login',
        requiresAuth: true,
    },
    {
        key: 'client_track',
        title: 'Follow your appointments',
        detail: 'Appointments shows when each one is and where it stands.',
        portal: '/portal/client/appointments',
        guest: '/login',
        requiresAuth: true,
    },
    {
        key: 'client_messages',
        title: 'Message your pro',
        detail: 'Open an appointment to write to your pro and read their updates.',
        portal: '/portal/client/appointments',
        guest: '/login',
        requiresAuth: true,
    },
    {
        key: 'client_account',
        title: 'Keep your account current',
        detail: 'Your contact details and password.',
        portal: '/portal/account',
        guest: '/login',
        requiresAuth: true,
    },
];

export function getQuickStartItems(role: GuideRole, isLoggedIn: boolean): QuickStartItem[] {
    return (role === ROLE_CONTRACTOR ? PRO_STEPS : CLIENT_STEPS).map(({ portal, guest, ...item }) => ({
        ...item,
        href: isLoggedIn ? portal : guest,
    }));
}

const PRO_TOUR: TourStep[] = [
    {
        id: 'tour_overview',
        title: 'Welcome',
        body: 'A short walk through how a pro works here: setting up, getting jobs, doing them, and quests.',
        targetId: 'overview',
    },
    {
        id: 'tour_register',
        title: 'Sign up and sign in',
        body: 'Create a pro account. Until setup is finished, signing in takes you back to it.',
        targetId: 'getting_started',
    },
    {
        id: 'tour_onboarding',
        title: 'Setting up as a pro',
        body: 'A few short screens: who you are, where you work, your skills, your hours, your equipment and your rate.',
        targetId: 'contractor_onboarding',
    },
    {
        id: 'tour_jobs',
        title: 'How jobs arrive',
        body: 'Customers book you through Homie once our team verifies you, and you can schedule your own jobs too. All of them are in Jobs.',
        targetId: 'receiving_jobs',
    },
    {
        id: 'tour_projects',
        title: 'Doing the job',
        body: 'Open a job to message the customer and move it along: on the way, arrived, in progress, done.',
        targetId: 'contractor_projects',
    },
    {
        id: 'tour_gamification',
        title: 'Quests and your daily brief',
        body: 'Quests earn XP and badges. The daily brief shows your day and the quests you are working on.',
        targetId: 'gamification',
    },
];

const CLIENT_TOUR: TourStep[] = [
    {
        id: 'tour_overview',
        title: 'Welcome',
        body: 'A short walk through booking a pro: signing up, booking by chat, and following your appointment.',
        targetId: 'overview',
    },
    {
        id: 'tour_register',
        title: 'Sign up and sign in',
        body: 'Create an account to hire a pro. Signing in takes you to your home page.',
        targetId: 'getting_started',
    },
    {
        id: 'tour_booking',
        title: 'Book by chat',
        body: 'Tell Homie the job, the address and when suits you. Homie gives you a price range and open times, and books the one you pick.',
        targetId: 'booking',
    },
    {
        id: 'tour_tracking',
        title: 'Follow your appointment',
        body: 'Open Appointments and pick one to see its details and messages. Your pro updates where it stands.',
        targetId: 'client_appointments',
    },
    {
        id: 'tour_account',
        title: 'Account',
        body: 'Change your contact details and password in Account at any time.',
        targetId: 'account',
    },
];

export function getTourSteps(role: GuideRole): TourStep[] {
    return role === ROLE_CONTRACTOR ? PRO_TOUR : CLIENT_TOUR;
}
