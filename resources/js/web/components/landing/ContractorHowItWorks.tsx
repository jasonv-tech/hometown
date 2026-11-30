import type { ReactElement } from 'react';
import { UserCheck, CalendarClock, Star, Network } from 'lucide-react';
import { HowItWorksSteps, type Step } from './HowItWorksSteps';

const steps: Step[] = [
    {
        n: '01',
        icon: <UserCheck className="h-5 w-5" aria-hidden="true" />,
        title: 'Sign up & get verified',
        body: 'Create your account and upload your ID. A person on our team reviews it and emails you when you are approved. Your calendar, customers, quotes and invoices work from the moment you sign up.',
    },
    {
        n: '02',
        icon: <CalendarClock className="h-5 w-5" aria-hidden="true" />,
        title: 'Set your hours & service area',
        body: 'Tell us your trades, your home ZIP, how far you travel and the hours you want to work. Customer bookings stay inside those hours.',
    },
    {
        n: '03',
        icon: <Star className="h-5 w-5" aria-hidden="true" />,
        title: 'Jobs drop onto your calendar',
        body: 'Customers describe the problem. Homie asks what it needs, gives them a price range and books a time you have open.',
    },
    {
        n: '04',
        icon: <Network className="h-5 w-5" aria-hidden="true" />,
        title: 'Pass overflow to your network',
        body: 'Got a job you can’t take? Pass it to a verified pro nearby and note the commission you agreed on. The two of you settle it.',
    },
];

export function ContractorHowItWorks(): ReactElement {
    return (
        <HowItWorksSteps
            id="contractor-flow"
            eyebrow="For Contractors"
            title="How it works for pros"
            lede="Homie answers your customers and books jobs inside your hours, while you work."
            steps={steps}
        />
    );
}
