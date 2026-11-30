import type { NavItem } from '@/types/navigation';

export const publicNavItems: NavItem[] = [
    { label: 'About', href: '/about' },
    { label: 'How it works', href: '/how-it-works' },
    // Finished jobs with real prices. Early in the list on purpose: it is the
    // fastest answer to "is this real", which is the question a stranger has.
    { label: 'Finished jobs', href: '/work' },
    { label: 'Guide', href: '/guide' },
    { label: 'Pricing', href: '/pricing' },
    { label: 'Contact', href: '/contact' },
];
