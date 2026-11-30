import './bootstrap';
import '../css/app.css';

import { lazy, StrictMode, Suspense, type ComponentType, type LazyExoticComponent, type ReactElement } from 'react';
import { createRoot } from 'react-dom/client';
import { WebAppProvider } from '@/providers/WebAppProvider';
import { ToastProvider } from '@/providers/ToastProvider';
import { LoadingState } from '@/components/shared/LoadingState';
import { PortalToaster } from '@/components/shared/PortalToaster';
import type { ChatThread } from '@/hooks/chat/types';
import type { PortalPageProps, ProfileContext, User } from '@/types/user';

// Web Platform Pages, React.lazy code splitting
import type { DevelopersData, StoreData } from './web/components/store/types';
import { EMPTY_DEVELOPERS, EMPTY_STORE } from './web/components/store/types';
import type { Honeypot } from './web/components/contact/ContactForm';
import type { RequestDetailData } from './web/pages/requests/RequestDetailPage';

const EMPTY_REQUEST: RequestDetailData = {
    item: { slug: '', name: '', text: '', kind: 'plugin', type: '', side: 'pros', cats: [], state: 'open' },
    votes: 0,
    builders: 0,
    related: [],
};
const SplashPage = lazy(() => import('./web/pages/SplashPage'));
const AboutPageV2 = lazy(() => import('./web/pages/landing-v2/AboutPageV2'));
const HowItWorksPageV2 = lazy(() => import('./web/pages/landing-v2/HowItWorksPageV2'));
const PricingPageV2 = lazy(() => import('./web/pages/landing-v2/PricingPageV2'));
const StorePage = lazy(() => import('./web/pages/store/StorePage'));
const DevelopersPage = lazy(() => import('./web/pages/developers/DevelopersPage'));
const RequestsPage = lazy(() => import('./web/pages/requests/RequestsPage'));
const RequestDetailPage = lazy(() => import('./web/pages/requests/RequestDetailPage'));
const PlanFaqPage = lazy(() => import('./web/pages/landing-v2/PlanFaqPage'));
const ContactPageV2 = lazy(() => import('./web/pages/landing-v2/ContactPageV2'));
const LoginPage = lazy(() => import('./web/pages/LoginPage'));
const TwoFactorChallengePage = lazy(() => import('./web/pages/TwoFactorChallengePage'));
const TwoFactorSetupPage = lazy(() => import('./web/pages/TwoFactorSetupPage'));
const RegisterPage = lazy(() => import('./web/pages/RegisterPage'));
const ChatPortalPage = lazy(() => import('./web/pages/ChatPortalPage'));
const PublicChatPage = lazy(() => import('./web/pages/PublicChatPage'));
const ShowcasePage = lazy(() => import('./web/pages/ShowcasePage'));
const ContractorDashboardV2 = lazy(() => import('./web/pages/v2/ContractorDashboard'));
const ContractorProjectsV2 = lazy(() => import('./web/pages/v2/ContractorProjects'));
const ContractorProjectDetailV2 = lazy(() => import('./web/pages/v2/ContractorProjectDetail'));
const ContractorCalendarV2 = lazy(() => import('./web/pages/v2/ContractorCalendar'));
const ContractorMessagesV2 = lazy(() => import('./web/pages/v2/ContractorMessages'));
const ContractorQuestsV2 = lazy(() => import('./web/pages/v2/ContractorQuests'));
const AccountManagerV2 = lazy(() => import('./web/pages/v2/AccountManager'));
const DailyBriefingV2 = lazy(() => import('./web/pages/v2/DailyBriefing'));
const ContractorEndOfDayV2 = lazy(() => import('./web/pages/v2/ContractorEndOfDay'));
const ContractorAnalyticsV2 = lazy(() => import('./web/pages/v2/ContractorAnalytics'));
const ContractorReviewsV2 = lazy(() => import('./web/pages/v2/ContractorReviews'));
const ContractorInvoicesV2 = lazy(() => import('./web/pages/v2/ContractorInvoices'));
const ContractorInvoiceDetailV2 = lazy(() => import('./web/pages/v2/ContractorInvoiceDetail'));
const ContractorEarningsV2 = lazy(() => import('./web/pages/v2/ContractorEarnings'));
const ContractorReferralsV2 = lazy(() => import('./web/pages/v2/ContractorReferrals'));
const ContractorNetworkV2 = lazy(() => import('./web/pages/v2/ContractorNetwork'));
const ContractorLeaderboardV2 = lazy(() => import('./web/pages/v2/ContractorLeaderboard'));
const ContractorCustomersV2 = lazy(() => import('./web/pages/v2/ContractorCustomers'));
const ContractorCustomerDetailV2 = lazy(() => import('./web/pages/v2/ContractorCustomerDetail'));
const ContractorLeadsV2 = lazy(() => import('./web/pages/v2/ContractorLeads'));
const ContractorQuotesV2 = lazy(() => import('./web/pages/v2/ContractorQuotes'));
const ContractorQuoteDetailV2 = lazy(() => import('./web/pages/v2/ContractorQuoteDetail'));
const ContractorVerificationV2 = lazy(() => import('./web/pages/v2/ContractorVerification'));
const ContractorTasksV2 = lazy(() => import('./web/pages/v2/ContractorTasks'));
const ContractorPaymentsV2 = lazy(() => import('./web/pages/v2/ContractorPayments'));
const ContractorInvitesV2 = lazy(() => import('./web/pages/v2/ContractorInvites'));
const ClientDashboardV2 = lazy(() => import('./web/pages/v2/client/ClientDashboard'));
const ClientAccountV2 = lazy(() => import('./web/pages/v2/client/ClientAccount'));
const ClientAppointmentsV2 = lazy(() => import('./web/pages/v2/client/ClientAppointments'));
const ClientAppointmentDetailV2 = lazy(() => import('./web/pages/v2/client/ClientAppointmentDetail'));
const ClientChatV2 = lazy(() => import('./web/pages/v2/client/ClientChat'));
const ClientInvoicesV2 = lazy(() => import('./web/pages/v2/client/ClientInvoices'));
const ClientInvoiceDetailV2 = lazy(() => import('./web/pages/v2/client/ClientInvoiceDetail'));
const ClientReviewsV2 = lazy(() => import('./web/pages/v2/client/ClientReviews'));
const ClientFavoritesV2 = lazy(() => import('./web/pages/v2/client/ClientFavorites'));
const ClientNotificationsV2 = lazy(() => import('./web/pages/v2/client/ClientNotifications'));
const ClientQuotesV2 = lazy(() => import('./web/pages/v2/client/ClientQuotes'));
const ClientQuoteDetailV2 = lazy(() => import('./web/pages/v2/client/ClientQuoteDetail'));
const ClientActivityV2 = lazy(() => import('./web/pages/v2/client/ClientActivity'));
const ClientReferralsV2 = lazy(() => import('./web/pages/v2/client/ClientReferrals'));
const OnboardingFlow = lazy(() => import('./pages/OnboardingFlow'));
const PlatformGuidePage = lazy(() => import('./web/pages/PlatformGuidePage'));
const BecomeContractorPage = lazy(() => import('./web/pages/BecomeContractorPage'));
const BecomeClientPage = lazy(() => import('./web/pages/BecomeClientPage'));
const PortalSupportPage = lazy(() => import('./web/pages/PortalSupportPage'));
const VerifyEmailPage = lazy(() => import('./web/pages/VerifyEmailPage'));
const PublicQuotePage = lazy(() => import('./web/pages/public/PublicQuote'));
const PublicInvitePage = lazy(() => import('./web/pages/public/PublicInvite'));
const ContractorQuickScheduleV2 = lazy(() => import('./web/pages/v2/ContractorQuickSchedule'));
const ContractorPublicProfileV2 = lazy(() => import('./web/pages/v2/ContractorPublicProfile'));
const BookingProfilePage = lazy(() => import('./web/pages/public/BookingProfile'));

type PortalPage = LazyExoticComponent<ComponentType<PortalPageProps>>;

/** Pages that read nothing from the server's markup. */
const PLAIN_PAGES: Record<string, LazyExoticComponent<ComponentType> | undefined> = {
    splash: SplashPage,
    'about-v2': AboutPageV2,
    'how-it-works-v2': HowItWorksPageV2,
    'pricing-v2': PricingPageV2,
    'plan-faq': PlanFaqPage,
    'contact-v2': ContactPageV2,
    'public-chat': PublicChatPage,
    showcase: ShowcasePage,
    login: LoginPage,
    'two-factor': TwoFactorChallengePage,
    register: RegisterPage,
    'homie-onboarding': OnboardingFlow,
    'booking-profile': BookingProfilePage,
    'public-quote': PublicQuotePage,
    'public-invite': PublicInvitePage,
};

/** Portal pages: each takes the signed-in person and their profiles. */
const PORTAL_PAGES: Record<string, PortalPage | undefined> = {
    'client-chat': ClientChatV2,
    'client-invoices': ClientInvoicesV2,
    'client-invoice-detail': ClientInvoiceDetailV2,
    'client-reviews': ClientReviewsV2,
    'client-favorites': ClientFavoritesV2,
    'client-notifications': ClientNotificationsV2,
    'client-quotes': ClientQuotesV2,
    'client-quote-detail': ClientQuoteDetailV2,
    'client-activity': ClientActivityV2,
    'client-referrals': ClientReferralsV2,
    'contractor-dashboard': ContractorDashboardV2,
    'client-dashboard': ClientDashboardV2,
    'client-account': ClientAccountV2,
    'client-appointments': ClientAppointmentsV2,
    'client-appointment-detail': ClientAppointmentDetailV2,
    'become-contractor': BecomeContractorPage,
    'become-client': BecomeClientPage,
    'contractor-quests': ContractorQuestsV2,
    'contractor-messages': ContractorMessagesV2,
    'contractor-projects': ContractorProjectsV2,
    'contractor-project-detail': ContractorProjectDetailV2,
    'contractor-calendar': ContractorCalendarV2,
    'daily-briefing': DailyBriefingV2,
    'contractor-end-of-day': ContractorEndOfDayV2,
    'account-manager': AccountManagerV2,
    'portal-support': PortalSupportPage,
    'contractor-analytics': ContractorAnalyticsV2,
    'contractor-reviews': ContractorReviewsV2,
    'contractor-invoices': ContractorInvoicesV2,
    'contractor-invoice-detail': ContractorInvoiceDetailV2,
    'contractor-earnings': ContractorEarningsV2,
    'contractor-referrals': ContractorReferralsV2,
    'contractor-network': ContractorNetworkV2,
    'contractor-leaderboard': ContractorLeaderboardV2,
    'contractor-customers': ContractorCustomersV2,
    'contractor-customer-detail': ContractorCustomerDetailV2,
    'contractor-leads': ContractorLeadsV2,
    'contractor-quotes': ContractorQuotesV2,
    'contractor-quote-detail': ContractorQuoteDetailV2,
    'contractor-tasks': ContractorTasksV2,
    'contractor-payments': ContractorPaymentsV2,
    'contractor-invites': ContractorInvitesV2,
    'contractor-quick-schedule': ContractorQuickScheduleV2,
    'contractor-verification': ContractorVerificationV2,
    'contractor-public-profile': ContractorPublicProfileV2,
};

/** A JSON attribute the Blade view printed on the mount point; the view is the contract for its shape. */
function dataOf<T>(container: HTMLElement, key: string, fallback: T): T {
    const raw = container.dataset[key];
    return raw ? (JSON.parse(raw) as T) : fallback;
}

/** The pages that take more than the person: the ones the view hands extra data. */
function specialPage(page: string, container: HTMLElement, props: PortalPageProps): ReactElement | null {
    const { user, profileContext } = props;
    switch (page) {
        case 'two-factor-setup':
            return <TwoFactorSetupPage next={container.dataset['next'] ?? '/'} />;
        case 'chat-portal':
            return (
                <ChatPortalPage
                    user={user}
                    initialChats={dataOf<ChatThread[]>(container, 'chats', [])}
                    profileContext={profileContext}
                />
            );
        case 'platform-guide':
            return <PlatformGuidePage user={user} />;
        case 'store':
            return <StorePage store={dataOf<StoreData>(container, 'store', EMPTY_STORE)} />;
        case 'developers':
            return <DevelopersPage data={dataOf<DevelopersData>(container, 'developers', EMPTY_DEVELOPERS)} />;
        case 'requests':
            return <RequestsPage honeypot={dataOf<Honeypot | null>(container, 'honeypot', null)} />;
        case 'request-detail':
            return (
                <RequestDetailPage
                    data={dataOf<RequestDetailData>(container, 'requestDetail', EMPTY_REQUEST)}
                    honeypot={dataOf<Honeypot | null>(container, 'honeypot', null)}
                />
            );
        case 'verify-email':
            return (
                <VerifyEmailPage
                    user={user}
                    email={container.dataset['email'] || null}
                    inviteCompany={container.dataset['inviteCompany'] || null}
                    inviteBrandColor={container.dataset['inviteBrandColor'] || null}
                />
            );
        default:
            return null;
    }
}

function pageFor(page: string, container: HTMLElement): ReactElement {
    const props: PortalPageProps = {
        user: dataOf<User | null>(container, 'user', null),
        profileContext: dataOf<ProfileContext | null>(container, 'profileContext', null),
    };
    const Portal = PORTAL_PAGES[page];
    if (Portal) return <Portal {...props} />;
    const Plain = PLAIN_PAGES[page] ?? SplashPage;
    return specialPage(page, container, props) ?? <Plain />;
}

const container = document.getElementById('web-app') ?? document.getElementById('app');

if (container) {
    createRoot(container).render(
        <StrictMode>
            <WebAppProvider>
                <ToastProvider>
                    <Suspense fallback={<LoadingState />}>
                        {pageFor(container.dataset['page'] ?? '', container)}
                    </Suspense>
                    <PortalToaster />
                </ToastProvider>
            </WebAppProvider>
        </StrictMode>,
    );
}
