import type { ReactElement } from 'react';
import { Camera, Brain, CheckCircle2 } from 'lucide-react';
import { HowItWorksSteps, type Step } from './HowItWorksSteps';

const steps: Step[] = [
    {
        n: '01',
        icon: <Camera className="h-5 w-5" aria-hidden="true" />,
        title: 'Send a photo and describe it',
        body: 'Take a picture of the problem and say what you need in your own words.',
    },
    {
        n: '02',
        icon: <Brain className="h-5 w-5" aria-hidden="true" />,
        title: 'Get a price and times',
        body: 'Homie gives you a price range and the open times of a local pro our team has verified.',
    },
    {
        n: '03',
        icon: <CheckCircle2 className="h-5 w-5" aria-hidden="true" />,
        title: 'Book, then pay your pro',
        body: 'Pick a time and create a free account, and the booking goes to your pro. You pay them directly; if they ask for a deposit, the quote shows it first.',
    },
];

export function HomeownerHowItWorks(): ReactElement {
    return (
        <HowItWorksSteps
            id="homeowner-flow"
            eyebrow="For Homeowners"
            title="How it works for homeowners"
            lede="Send a photo and a sentence, then pick a time with a pro."
            steps={steps}
            footnote="Homeowners pay no fee to Hometown Workforce."
        />
    );
}
