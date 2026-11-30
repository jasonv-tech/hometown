import React from 'react';
import type { User } from '@/types/user';
import { pageProps } from './features/developer/page-props';

/** The contractor pages served by the portal entry, by their data-page name. */
const PAGES = {
    'contractor-calculator': React.lazy(() => import('./features/calculator/contractor-calculator')),
    'contractor-service-request': React.lazy(() => import('./features/service-request/contractor-service-request')),
    'contractor-developer': React.lazy(() => import('./features/business-api/contractor-developer')),
    'contractor-store': React.lazy(() => import('./features/store/contractor-store')),
    'contractor-store-installed': React.lazy(() => import('./features/store/contractor-store-installed')),
    'contractor-store-plugin': React.lazy(() => import('./features/store/contractor-store-plugin')),
} as const;

/** The page the element names, or null when it is not one of these. */
export function contractorPage(data: DOMStringMap): React.ReactElement | null {
    const page = data['page'] ?? '';
    if (!Object.hasOwn(PAGES, page)) return null;
    const Page = PAGES[page as keyof typeof PAGES] as unknown as React.ComponentType<Record<string, unknown>>;
    const user = pageProps(data['user']) as unknown as User | null;

    return <Page user={user} {...(pageProps(data['props']) ?? {})} />;
}
