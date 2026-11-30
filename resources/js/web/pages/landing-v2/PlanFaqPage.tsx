import type { ReactNode, ReactElement } from 'react';
import { CreditCard, Gift, ShieldCheck, type LucideIcon } from 'lucide-react';
import { GlassNavbar } from '@/web/components/landing/GlassNavbar';
import { FooterExtended } from '@/components/shared/FooterExtended';
import { FREE_UNTIL_LABEL, PRICE_AFTER, PRICE_KNOWN, PRICE_LINE, PRO_PRICE } from '@/web/lib/offer';

/**
 * /faq/plan: what the end of the free access means for a pro, in plain words.
 * The three emails before the end link here. Date and prices come from
 * config/offer.php through lib/offer.ts.
 */

// "December 1" never breaks between the month and the day.
const until = FREE_UNTIL_LABEL.replace(' ', '\u00a0');

const strong = 'font-medium text-foreground';

const summary: { when: string; what: string; icon: LucideIcon }[] = [
    { when: `Until ${until}`, what: 'Everything in the app is free. No card, nothing to cancel.', icon: Gift },
    {
        when: `From ${until}`,
        what: `The tools that need a plan pause until you choose one. ${PRICE_LINE}`,
        icon: CreditCard,
    },
    {
        when: 'Always',
        what: 'Your account, customers and jobs stay yours, and the free tools keep working.',
        icon: ShieldCheck,
    },
];

const questions: { q: string; a: ReactNode }[] = [
    {
        q: 'Will I be charged automatically?',
        a: 'Not unless you choose a plan. If you do, the App Store or Google Play charges you when the 7-day free trial ends, then every month or year until you cancel.',
    },
    {
        q: 'What does each plan cost?',
        a: PRICE_KNOWN ? (
            <>
                <strong className={strong}>Pro</strong> is {PRO_PRICE}: quotes from a photo, magic links for customer
                photos, unlimited jobs, photos and receipts, and sync across your devices.{' '}
                <strong className={strong}>Workforce</strong> is {PRICE_AFTER}: everything in Pro, plus the business
                number that answers and books your customers for you. Both start with a 7-day free trial.
            </>
        ) : (
            'You will see every plan and its price in the app before you pay anything. We will also email you two weeks before your free access ends.'
        ),
    },
    {
        q: 'How do I choose a plan?',
        a: (
            <>
                From {until}, open the app, go to <strong className={strong}>Settings</strong> and tap{' '}
                <strong className={strong}>Upgrade to Pro</strong>. Both plans are there. You pay through the App Store
                on iPhone or Google Play on Android.
            </>
        ),
    },
    {
        q: 'What happens if I don’t choose one?',
        a: 'Your account stays open. Your customers, jobs and history stay where they are, and the free tools keep working. Photo quotes, receipt scanning, How To guides and Find contractors wait for Pro, and the business number stops answering for you until you have Workforce.',
    },
    {
        q: 'Can I cancel later?',
        a: 'Anytime, with no fee. On iPhone, open the Settings app, tap your name, then Subscriptions. On Android, open Google Play, tap your profile, then Payments & subscriptions.',
    },
    {
        q: 'I still have a question.',
        a: (
            <>
                Write to us from the{' '}
                <a href="/contact" className="font-medium text-foreground underline-offset-4 hover:underline">
                    contact page
                </a>{' '}
                and our team will reply.
            </>
        ),
    },
];

export default function PlanFaqPage(): ReactElement {
    return (
        <div className="min-h-screen bg-background text-foreground">
            <a
                href="#main"
                className="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-[100] focus:rounded-lg focus:bg-primary focus:px-4 focus:py-2 focus:text-primary-foreground"
            >
                Skip to content
            </a>

            <GlassNavbar />

            <main id="main" className="mx-auto max-w-7xl px-4 pt-32 pb-24 sm:px-6 sm:pt-40 lg:px-8">
                <div className="mx-auto max-w-2xl text-center">
                    <h1 className="text-4xl font-semibold tracking-tight sm:text-5xl">What happens on {until}</h1>
                    <p className="mt-5 text-lg leading-8 text-balance text-muted-foreground">
                        Everything in Hometown Workforce is free until {until}. This page explains what changes on that
                        date.
                    </p>
                </div>

                <dl className="mt-14 grid gap-4 md:grid-cols-3">
                    {summary.map(({ when, what, icon: Icon }) => (
                        <div key={when} className="rounded-2xl border border-border bg-card p-6">
                            <dt className="flex items-center gap-3 text-base font-semibold text-foreground">
                                <span className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-border bg-background">
                                    <Icon className="h-4 w-4" aria-hidden="true" />
                                </span>
                                {when}
                            </dt>
                            <dd className="mt-4 text-sm leading-6 text-muted-foreground">{what}</dd>
                        </div>
                    ))}
                </dl>

                <section className="mt-24" aria-labelledby="plan-questions">
                    <h2 id="plan-questions" className="text-center text-3xl font-semibold tracking-tight">
                        Common questions about the plan
                    </h2>
                    <div className="mt-12 grid gap-x-12 gap-y-10 md:grid-cols-2">
                        {questions.map((item) => (
                            <div key={item.q}>
                                <h3 className="text-lg font-semibold tracking-tight">{item.q}</h3>
                                <p className="mt-2 leading-7 text-muted-foreground">{item.a}</p>
                            </div>
                        ))}
                    </div>
                </section>
            </main>

            <FooterExtended />
        </div>
    );
}
