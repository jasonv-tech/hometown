import type { ReactElement } from 'react';
import { MessageCircle, Calendar, Star } from 'lucide-react';

import { GuideSection, StepCard, FaqItem } from '@/web/components/GuideSection';
import { CLIENT_TIPS_FAQ } from '@/data/guide-sections';

interface SectionProps {
    isLoggedIn: boolean;
    highlighted?: boolean;
}

function CustomerClientAppointments({ isLoggedIn, highlighted }: SectionProps): ReactElement {
    return (
        <GuideSection
            id="client_appointments"
            title="Your appointments"
            icon={<Calendar className="h-5 w-5" />}
            highlighted={highlighted}
        >
            <div className="space-y-4 rounded-xl border border-border bg-card p-6">
                <StepCard
                    num={1}
                    icon={<Calendar className="h-5 w-5 text-foreground" />}
                    title="Open Appointments"
                    href={isLoggedIn ? '/portal/client/appointments' : '/login'}
                    hrefLabel={isLoggedIn ? 'Open Appointments' : 'Sign in'}
                >
                    Your appointments, coming up and past. Pick one to see its details.
                </StepCard>
                <StepCard
                    num={2}
                    icon={<MessageCircle className="h-5 w-5 text-foreground" />}
                    title="Open an appointment for details"
                >
                    It shows your pro, the time, the address, the price and your messages with the pro.
                </StepCard>
            </div>
        </GuideSection>
    );
}

function CustomerClientTips({ highlighted }: { highlighted?: boolean }): ReactElement {
    return (
        <GuideSection id="client_tips" title="Tips" icon={<Star className="h-5 w-5" />} highlighted={highlighted}>
            <div className="space-y-3 rounded-xl border border-border bg-card p-6">
                {CLIENT_TIPS_FAQ.map((item) => (
                    <FaqItem key={item.question} question={item.question} answer={item.answer} links={item.links} />
                ))}
            </div>
        </GuideSection>
    );
}

export function ClientSections({
    isLoggedIn,
    highlightSectionId,
}: {
    isLoggedIn: boolean;
    highlightSectionId: string | null;
}): ReactElement {
    return (
        <>
            <CustomerClientAppointments
                isLoggedIn={isLoggedIn}
                highlighted={highlightSectionId === 'client_appointments'}
            />
            <CustomerClientTips highlighted={highlightSectionId === 'client_tips'} />
        </>
    );
}
