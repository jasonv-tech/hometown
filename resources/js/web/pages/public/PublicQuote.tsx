import type { ReactElement } from 'react';
import { useEffect, useRef, useState } from 'react';
import { usePageProps } from '@/hooks/usePageProps';
import { brandStyle } from '@/lib/brandColor';
import { ApprovalCard } from '@/web/components/public-quote/ApprovalCard';
import { StateBanner } from '@/web/components/public-quote/Banners';
import { QuoteDocument } from '@/web/components/public-quote/QuoteDocument';
import type { PublicQuoteData } from '@/web/components/public-quote/quoteData';

export default function PublicQuote(): ReactElement | null {
    const initial = usePageProps<PublicQuoteData | null>('quote', null);
    const [quote, setQuote] = useState(initial);
    const bannerRef = useRef<HTMLDivElement>(null);
    const answeredRef = useRef(false);

    // Once the customer answers, the page goes up to the banner that says what happened.
    useEffect(() => {
        if (!answeredRef.current) return;
        window.scrollTo({ top: 0, behavior: 'smooth' });
        bannerRef.current?.focus({ preventScroll: true });
    }, [quote?.state]);

    if (!quote) return null;

    const onAnswered = (next: PublicQuoteData): void => {
        answeredRef.current = true;
        setQuote(next);
    };
    const company = quote.company.name ?? 'your pro';

    return (
        <div
            className="min-h-screen bg-muted/40 px-4 py-8 sm:py-12 dark:bg-background print:bg-white print:p-0"
            style={brandStyle(quote.company.brand_color)}
        >
            <main className="mx-auto max-w-3xl space-y-4">
                <div ref={bannerRef} tabIndex={-1} className="outline-none" aria-live="polite">
                    <StateBanner quote={quote} company={company} />
                </div>
                <QuoteDocument quote={quote} />
                {quote.state === 'open' ? (
                    <ApprovalCard quote={quote} company={company} onAnswered={onAnswered} />
                ) : null}
                <p className="pt-2 text-center text-xs text-muted-foreground print:hidden">
                    Powered by Hometown Workforce
                </p>
            </main>
        </div>
    );
}
