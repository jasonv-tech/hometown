import { useEffect, useRef, useState, type ReactElement } from 'react';
import { useImageHint } from '@/components/chat/useImageHint';
import { FooterExtended } from '@/components/shared/FooterExtended';
import { Reveal } from '@/components/shared/Reveal';
import { AppShowcase } from '@/web/components/landing/AppShowcase';
import { StoreTeaser } from '@/web/components/store/StoreTeaser';
import type { Audience } from '@/web/components/landing/AudienceToggle';
import { ContractorHowItWorks } from '@/web/components/landing/ContractorHowItWorks';
import { GlassNavbar } from '@/web/components/landing/GlassNavbar';
import {
    GuestChatModals,
    useGuestChatGate,
    type GuestChatGate,
} from '@/web/components/landing/guest-chat/useGuestChatGate';
import { HeroAudienceSlider } from '@/web/components/landing/HeroAudienceSlider';
import { CompactReviewsBar } from '@/web/components/landing/home/CompactReviewsBar';
import { ActiveChat, WelcomeComposer } from '@/web/components/landing/home/HeroChat';
import {
    DemoSection,
    FaqSection,
    FinalCta,
    ReviewsSection,
    SocialNetworkPitch,
} from '@/web/components/landing/home/MarketingSections';
import { HomeownerHowItWorks } from '@/web/components/landing/HomeownerHowItWorks';
import { HomieFloatingChat } from '@/web/components/landing/HomieFloatingChat';
import { PillarTrio } from '@/web/components/landing/PillarTrio';
import { PlatformShowcase } from '@/web/components/landing/PlatformShowcase';
import { PricingTier } from '@/web/components/landing/PricingTier';

/** Whether the hero is on screen: the floating chat stays away while it is. */
function useOnScreen(ref: React.RefObject<HTMLElement>): boolean {
    const [visible, setVisible] = useState(true);
    useEffect(() => {
        const el = ref.current;
        if (!el) return;
        const obs = new IntersectionObserver(
            ([entry]) => {
                if (entry) setVisible(entry.isIntersecting);
            },
            { threshold: 0.1 },
        );
        obs.observe(el);
        return () => {
            obs.disconnect();
        };
    }, [ref]);
    return visible;
}

/** The hero before the conversation: one headline per audience, the chat box, and the reviews. */
function Welcome({
    gate,
    audience,
    setAudience,
}: {
    gate: GuestChatGate;
    audience: Audience;
    setAudience: (audience: Audience) => void;
}): ReactElement {
    const hint = useImageHint(gate.chat.messages);
    return (
        <div className="flex flex-1 flex-col items-center justify-center text-center">
            <div className="flex w-full flex-col items-center">
                {/* One hero, two audiences; the chat stays below either way. Not in a Reveal: the headline is the
                    page's largest paint, and it shows at once. */}
                <HeroAudienceSlider value={audience} onAudienceChange={setAudience} />
                <Reveal delay={120} className="w-full">
                    <div className="relative mt-6 w-full sm:mt-8 md:mt-10">
                        {/* The photo nudge is the homeowner's; on the pro panel it sat on the pro's own button. */}
                        <WelcomeComposer gate={gate} hint={hint} showHint={audience === 'homeowner'} />
                    </div>
                </Reveal>
                <Reveal delay={200} className="w-full">
                    <p className="mt-4 px-4 text-center text-xs text-muted-foreground sm:mt-6 sm:px-2 md:text-sm">
                        Scheduling services helps create mom &amp; pop businesses in your community.
                    </p>
                </Reveal>
                <Reveal delay={240} className="w-full overflow-hidden">
                    <div className="mt-6 px-1 sm:mt-8">
                        <CompactReviewsBar
                            onOpenFull={() => {
                                gate.setShowReviewsModal(true);
                            }}
                        />
                    </div>
                </Reveal>
            </div>
        </div>
    );
}

export default function PublicChatPage(): ReactElement {
    const gate = useGuestChatGate();
    const heroRef = useRef<HTMLElement>(null);
    const heroVisible = useOnScreen(heroRef);
    // Which hero panel is showing; homeowner first. More in docs/internal/audit/PublicChatPage.tsx.md.
    const [heroAudience, setHeroAudience] = useState<Audience>('homeowner');
    const { hasMessages } = gate.chat;

    return (
        <div className="relative min-h-screen overflow-x-hidden bg-background text-foreground">
            <a
                href="#main"
                className="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-[100] focus:rounded-lg focus:bg-primary focus:px-4 focus:py-2 focus:text-primary-foreground"
            >
                Skip to content
            </a>
            <GlassNavbar />
            <main id="main">
                {/* The welcome grows with its content; the conversation is pinned to the viewport. More in
                    docs/internal/audit/PublicChatPage.tsx.md. */}
                <section
                    ref={heroRef}
                    className={`relative flex flex-col pt-20 sm:pt-28 ${hasMessages ? 'h-[calc(100dvh-4rem)]' : 'min-h-[calc(100dvh-4rem)]'}`}
                >
                    <div className="relative z-10 mx-auto flex min-h-0 w-full max-w-2xl flex-1 flex-col px-4 sm:max-w-3xl sm:px-6 lg:max-w-4xl">
                        {hasMessages ? (
                            <ActiveChat gate={gate} />
                        ) : (
                            <Welcome gate={gate} audience={heroAudience} setAudience={setHeroAudience} />
                        )}
                    </div>
                </section>
                {/* The hero's toggle drives the app slider under it. */}
                <AppShowcase audience={heroAudience} onAudienceChange={setHeroAudience} />
                {/* Right under the slider: that it is free is the one fact that makes a pro sign up. */}
                <PricingTier />
                <StoreTeaser />
                <SocialNetworkPitch />
                <div id="marketing-content">
                    <PillarTrio />
                    <PlatformShowcase />
                    <DemoSection />
                    {heroAudience === 'contractor' ? <ContractorHowItWorks /> : <HomeownerHowItWorks />}
                    <ReviewsSection />
                    <FaqSection audience={heroAudience} />
                    <FinalCta />
                </div>
            </main>
            <FooterExtended />
            <HomieFloatingChat hidden={heroVisible} />
            <GuestChatModals gate={gate} sessionId={gate.chat.sessionId} />
        </div>
    );
}
