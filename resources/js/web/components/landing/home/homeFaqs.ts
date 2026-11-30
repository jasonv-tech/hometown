import { FREE_UNTIL_LABEL, PRICE_LINE } from '@/web/lib/offer';

// The number on the About page; kept in step with the Contact class on the server.
const SUPPORT_PHONE = '(601) 385-1449';

export const proFaqs: { q: string; a: string }[] = [
    {
        q: 'What does Homie do for me?',
        a: 'It answers your customers when you can’t. They describe the job, with a photo if they have one. Homie asks what it needs to know, gives them a price and books a time you have open. The job shows up on your calendar.',
    },
    {
        q: 'I work alone. Is this more than I need?',
        a: 'It was built for one-person businesses. Quotes, invoices, customers, your calendar and your messages are in one place, and nothing is priced per seat.',
    },
    {
        q: 'How does the “2 pros per trade per area” work?',
        a: 'We cap the number of verified contractors per trade per service area at two. That keeps the platform from turning into a race-to-the-bottom auction, and means every contractor gets real, protected territory.',
    },
    {
        q: `What happens after ${FREE_UNTIL_LABEL}?`,
        a: `The free tools stay free. The tools that need a plan pause until you choose one in the app. ${PRICE_LINE} Nobody is charged without choosing a plan first. No contract, cancel anytime.`,
    },
    {
        q: 'Do I have to use the pro network?',
        a: 'No. You can use the calendar and the CRM on their own. The network is there for the days you want to pass a job on or take one.',
    },
    {
        q: 'Can I keep using Jobber or Housecall Pro while I try this?',
        a: 'Yes. There is no contract and nothing to move over. Try it next to what you use today and keep what works.',
    },
    {
        q: 'How does payment work?',
        a: 'Your customers pay you directly, the way you get paid today. Hometown Workforce never holds your money or takes a cut of the job.',
    },
    {
        q: 'What if my area has no other pros yet?',
        a: 'Everything else works the same: Homie, the calendar and the CRM. The network grows as more pros join, and being first in your trade holds one of the two places in your area.',
    },
];

// What homeowners ask, for the side of the page they chose in the hero.
export const homeownerFaqs: { q: string; a: string }[] = [
    {
        q: 'Does it cost me anything to use?',
        a: 'No. You never pay Hometown Workforce. You pay your pro for the work. Homie gives you a price range before you book and tells you when materials are extra.',
    },
    {
        q: 'Who comes to my house?',
        a: 'A local pro our team has verified. You see their business before you book, and you can message them from your account.',
    },
    {
        q: 'How does Homie know the price?',
        a: 'It asks about the job, like the size and what is there now, and prices it from your pro’s rate and the hours the job takes. It tells you when materials are not included.',
    },
    {
        q: 'Can I change or cancel an appointment?',
        a: 'Yes. You can cancel from your account, or message your pro to find a better time.',
    },
    {
        q: 'What if something goes wrong?',
        a: `Message your pro first. If that does not fix it, call us at ${SUPPORT_PHONE}.`,
    },
];
