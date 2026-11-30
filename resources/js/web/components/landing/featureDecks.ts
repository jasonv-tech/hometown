import type { Audience } from './AudienceToggle';

export interface Slide {
    /** Screenshot, or a pair to show the before → after story side by side. */
    image: string | { before: string; after: string };
    alt: string;
    /** Small line above the heading, such as "WELCOME!". */
    eyebrow?: string;
    title: string;
    /** One entry per paragraph. */
    body: string[];
}

/**
 * The two decks, in the owner's words: the copy of the WEBSITE SLIDER mockup, verbatim. More in
 * docs/internal/audit/FeatureSlider.tsx.md.
 */
export const FEATURE_DECKS: Record<Audience, [Slide, ...Slide[]]> = {
    contractor: [
        {
            image: '/images/app-screens/11_slide_job.png',
            alt: 'The messenger, with each conversation already priced and scheduled',
            eyebrow: 'WELCOME!',
            title: 'For the solo service pro who uses text to manage their business!',
            body: [
                'We provide you with a phone number and messenger that will turn your skills into a business.',
                'No marketing team. No secretary. No bookkeeper needed. Our app takes care of everything, so you can focus on making money.',
            ],
        },
        {
            image: '/images/app-screens/20_pro_availability.png',
            alt: 'Setting the working hours for each day of the week',
            title: 'Establish your availability. Work as much or as little as you like.',
            body: [],
        },
        {
            image: '/images/app-screens/10_slide_conversation.png',
            alt: 'The assistant answering a customer and confirming the job',
            title: "Your AI assistant completes conversations while you're busy working",
            body: [],
        },
        {
            image: '/images/app-screens/21_pro_calendar.png',
            alt: 'A week of jobs booked inside the hours the contractor set',
            title: 'Jobs are automatically scheduled based on your set rate & current availability.',
            body: [],
        },
        {
            image: '/images/app-screens/22_pro_estimate.png',
            alt: 'An estimate with labor, materials and live store prices per item',
            title: 'Instantly turn images into accurate estimates and material price lists.',
            body: [],
        },
        {
            image: '/images/app-screens/04_store_03_jobs_screen.png',
            alt: 'The job list filling up with incoming work',
            title: 'We become your marketing team! Get free jobs from the website & referrals from contractors.',
            body: [],
        },
    ],
    homeowner: [
        {
            image: '/images/app-screens/10_slide_conversation.png',
            alt: 'A chat that returns a price and a start time in seconds',
            eyebrow: 'WELCOME!',
            title: 'The easiest conceivable way to hire home service professionals',
            body: [
                'Take a picture of your problem, add your ZIP and a short description.',
                'In seconds, get an estimated price and earliest available start time to choose from.',
            ],
        },
        {
            image: '/images/app-screens/23_con_before_after.png',
            alt: 'The before and after gallery, with a book now button on each job',
            title: 'Browse before-and-after pics from all over the country, book similar services with the push of a button.',
            body: [],
        },
    ],
};

/** Every file a slide shows: one screen, or the before → after pair. */
export function sourcesOf(slide: Slide): string[] {
    return typeof slide.image === 'string' ? [slide.image] : [slide.image.before, slide.image.after];
}
