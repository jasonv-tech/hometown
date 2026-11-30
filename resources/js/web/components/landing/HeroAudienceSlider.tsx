import { useState, type ReactElement } from 'react';
import { ArrowRight } from 'lucide-react';
import { AudienceToggle, type Audience } from './AudienceToggle';
import { FREE_UNTIL_LABEL } from '@/web/lib/offer';
import { cn } from '@/lib/utils';

/**
 * The hero copy for each audience. The homeowner panel is the site's original hero and the contractor headline is copy
 * from the business owner; both are kept word for word. The contractor paragraph is ours. The strings live here alone,
 * so changing them touches one file.
 */
const HERO_PANELS: Record<Audience, { headline: string; highlight: string; body: string; cta: string; href: string }> =
    {
        contractor: {
            headline: 'Our mission is to help service pros become ',
            highlight: 'self employed',
            body:
                'Your assistant answers your customers, prices the job and books it on your calendar. ' +
                'Quotes, invoices, customers and scheduling in one place.',
            cta: `Start free until ${FREE_UNTIL_LABEL}`,
            href: '/register?role=contractor',
        },
        homeowner: {
            headline: 'Hometown Workforce connects homeowners with ',
            highlight: 'trusted local contractors',
            body: 'Take a picture of your problem and in seconds get an estimated price & start times to choose from.',
            cta: 'Describe your job',
            href: '#live-demo',
        },
    };

/**
 * Two hero panels behind one switch: Service Pro and Consumer. The headline is the page's largest text, so it paints
 * with the page: no script library stands between the visitor and it, and the first panel does not animate in. Only a
 * switch the visitor makes slides the new panel in (a CSS animation that reduced motion turns off).
 */
export function HeroAudienceSlider({
    value,
    onAudienceChange,
}: {
    /**
     * Who the page is currently addressing. Controlled by the page, because the same choice is also made further down
     * by the SERVICE PRO / CONSUMER cards , when the hero owned its own copy of it, picking CONSUMER down there left
     * these pills still reading "For Service Pros".
     */
    value?: Audience;
    onAudienceChange?: (a: Audience) => void;
}): ReactElement {
    // Homeowner is the default: bookings are what the homepage is for, and a
    // visitor who lands on recruiting copy books nothing.
    const [uncontrolled, setUncontrolled] = useState<Audience>('homeowner');
    const audience = value ?? uncontrolled;
    // The first panel is part of the page; only one the visitor asked for slides in.
    const [switched, setSwitched] = useState(false);

    const select = (next: Audience) => {
        setSwitched(true);
        setUncontrolled(next);
        onAudienceChange?.(next);
    };

    const panel = HERO_PANELS[audience];

    return (
        <div className="flex w-full flex-col items-center">
            <AudienceToggle value={audience} onChange={select} className="mb-6" />

            {/* aria-live so a screen-reader user hears the panel change they just
          asked for, rather than silence. */}
            <div className="w-full" aria-live="polite">
                <div key={audience} className={cn('flex w-full flex-col items-center text-center', switched && '')}>
                    <h1 className="mx-auto max-w-[22rem] px-3 text-[2rem] leading-[1.08] font-semibold tracking-[-0.03em] sm:max-w-4xl sm:px-4 sm:text-5xl lg:text-[3.75rem]">
                        <span className="text-foreground">{panel.headline}</span>
                        <span className="underline decoration-primary decoration-[0.14em] underline-offset-[0.12em]">
                            {panel.highlight}
                        </span>
                        <span className="text-foreground">.</span>
                    </h1>

                    <p className="mx-auto mt-5 max-w-[26rem] px-4 text-base leading-relaxed text-muted-foreground sm:mt-6 sm:max-w-2xl sm:text-lg">
                        {panel.body}
                    </p>

                    {/*
                     * The consumer path continues straight into the chat below, so it doesn't get a competing button,
                     * only the pro path needs one.
                     */}
                    {audience === 'contractor' && (
                        <a
                            href={panel.href}
                            className="group mt-7 inline-flex h-12 items-center gap-2 rounded-full bg-primary px-7 text-sm font-semibold text-primary-foreground shadow-[inset_0_1px_0_rgb(255_255_255/0.3),0_10px_30px_-12px_var(--primary)] transition-[transform,box-shadow] duration-300 ease-[cubic-bezier(0.16,1,0.3,1)] focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none"
                        >
                            {panel.cta}
                            <ArrowRight className="h-4 w-4 transition-transform duration-300" aria-hidden="true" />
                        </a>
                    )}
                </div>
            </div>
        </div>
    );
}
