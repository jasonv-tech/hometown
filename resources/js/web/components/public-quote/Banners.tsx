import type { ReactElement, ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import { IconAlertTriangle, IconCircleCheck, IconCircleX, IconEye } from '@/components/icons';
import { formatDate } from '@/lib/formatters';
import { cn } from '@/lib/utils';
import { ContactLinks } from '@/web/components/shared/ContactLinks';
import { LONG_DATE, dateAndTime, money, type PublicQuoteData } from './quoteData';

const TONES = {
    neutral: 'border-border bg-card text-foreground',
    success:
        'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950/60 dark:text-emerald-100',
    warning: 'border-border bg-muted text-orange-700 dark:border-amber-900 dark:bg-amber-950/60 dark:text-amber-100',
};

function Banner({
    tone,
    icon,
    title,
    children,
}: {
    tone: keyof typeof TONES;
    icon: ReactNode;
    title: string;
    children?: ReactNode;
}): ReactElement {
    return (
        <div className={cn('flex gap-3 rounded-xl border px-5 py-4 sm:px-8 sm:py-5', TONES[tone])}>
            {icon}
            <div className="min-w-0 flex-1">
                <p className="font-semibold">{title}</p>
                {children}
            </div>
        </div>
    );
}

export function Contact({ quote, className }: { quote: PublicQuoteData; className?: string }): ReactElement {
    const { phone, email, website } = quote.company;
    // The server falls back to the owner's phone and email, so this is a business with no way listed at all.
    if (!phone && !email && !website) {
        return (
            <p className={cn('text-sm', className)}>
                {quote.company.name ?? 'The business'} will contact you about this quote.
            </p>
        );
    }
    return <ContactLinks phone={phone} email={email} website={website} className={className} strong />;
}

interface BannerProps {
    quote: PublicQuoteData;
    company: string;
}

/** The pro opening their own link sees it as their customer will, and is told so. */
function PreviewBanner({ quote }: { quote: PublicQuoteData }): ReactElement {
    return (
        <Banner
            tone="neutral"
            icon={<IconEye className="mt-0.5 size-5 shrink-0" aria-hidden />}
            title="Preview of your quote"
        >
            <p className="mt-1 text-sm text-pretty">
                {quote.customer.name ?? 'Your customer'} approves or declines the quote on this page. Opening it
                yourself does not mark it as viewed.
            </p>
        </Banner>
    );
}

function deadlineOf(quote: PublicQuoteData, company: string): string {
    if (!quote.valid_until) return `${company} is waiting for your response.`;
    return quote.days_left === 0
        ? 'Today is the last day to approve.'
        : `Approve by ${formatDate(quote.valid_until, LONG_DATE)}.`;
}

/** The total and the deadline, with a button down to where the customer signs. */
function OpenBar({ quote, company }: BannerProps): ReactElement {
    return (
        <div className="flex flex-col gap-4 rounded-xl border border-border bg-card px-5 py-4 text-foreground sm:flex-row sm:items-center sm:justify-between sm:px-8 sm:py-5 print:hidden">
            <div>
                <p className="font-semibold">Total {money(quote.total_cents, quote.currency)}</p>
                <p className="mt-1 text-sm text-muted-foreground">{deadlineOf(quote, company)}</p>
            </div>
            <Button
                size="lg"
                className="w-full sm:w-auto"
                onClick={() => {
                    const card = document.getElementById('approve-heading');
                    card?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    card?.focus({ preventScroll: true });
                }}
            >
                Review and sign
            </Button>
        </div>
    );
}

function Signature({ signature }: { signature: NonNullable<PublicQuoteData['signature']> }): ReactElement {
    return (
        <div className="mt-3 flex flex-col items-start gap-2">
            {signature.image ? (
                <div className="rounded-md border border-emerald-200 bg-white p-2 dark:border-emerald-800 dark:bg-transparent">
                    <img
                        src={signature.image}
                        alt={`Signature of ${signature.name}`}
                        className="h-12 w-auto max-w-[17rem] object-contain dark:invert"
                    />
                </div>
            ) : null}
            <p className="text-sm">
                Signed by {signature.name}
                {signature.signed_at ? ` on ${dateAndTime(signature.signed_at)}` : null}
            </p>
        </div>
    );
}

function ApprovedBanner({ quote, company }: BannerProps): ReactElement {
    const deposit = quote.deposit_cents > 0 ? money(quote.deposit_cents, quote.currency) : null;
    return (
        <Banner
            tone="success"
            icon={<IconCircleCheck className="mt-0.5 size-5 shrink-0" aria-hidden />}
            title={`Approved on ${formatDate(quote.approved_at, LONG_DATE)}`}
        >
            {quote.signature ? <Signature signature={quote.signature} /> : null}
            <p className="mt-3 text-sm text-pretty">
                Next step: contact {company} to schedule the work{deposit ? ` and pay the ${deposit} deposit` : null}.
            </p>
            <Contact quote={quote} className="mt-2" />
        </Banner>
    );
}

function DeclinedBanner({ quote, company }: BannerProps): ReactElement {
    return (
        <Banner
            tone="neutral"
            icon={<IconCircleX className="mt-0.5 size-5 shrink-0" aria-hidden />}
            title={`You declined this quote on ${formatDate(quote.declined_at, LONG_DATE)}`}
        >
            <p className="mt-1 text-sm text-pretty">If you change your mind, contact {company} for a new quote.</p>
            <Contact quote={quote} className="mt-2" />
        </Banner>
    );
}

function ExpiredBanner({ quote, company }: BannerProps): ReactElement {
    return (
        <Banner
            tone="warning"
            icon={<IconAlertTriangle className="mt-0.5 size-5 shrink-0" aria-hidden />}
            title={
                quote.valid_until
                    ? `This quote expired on ${formatDate(quote.valid_until, LONG_DATE)}`
                    : 'This quote has expired'
            }
        >
            <p className="mt-1 text-sm text-pretty">Contact {company} for an updated quote.</p>
            <Contact quote={quote} className="mt-2" />
        </Banner>
    );
}

/** Where the quote stands, at the top of the page. */
export function StateBanner({ quote, company }: BannerProps): ReactElement {
    if (quote.state === 'open') {
        return quote.preview ? <PreviewBanner quote={quote} /> : <OpenBar quote={quote} company={company} />;
    }
    if (quote.state === 'approved') return <ApprovedBanner quote={quote} company={company} />;
    if (quote.state === 'declined') return <DeclinedBanner quote={quote} company={company} />;
    return <ExpiredBanner quote={quote} company={company} />;
}
