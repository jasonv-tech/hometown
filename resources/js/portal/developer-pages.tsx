import React from 'react';
import type { User } from '@/types/user';
import { ApiHostContext } from './features/developer/api-host';
import { pageProps } from './features/developer/page-props';

/**
 * The developer portal's pages by their data-page name, each loaded when first opened. A page reads the
 * props its controller rendered into data-props, plus the signed-in user.
 */
const PAGES = {
    'developer-dashboard': React.lazy(() => import('./pages/developer-dashboard')),
    'developer-keys': React.lazy(() => import('./pages/developer-keys')),
    'developer-usage': React.lazy(() => import('./pages/developer-usage')),
    'developer-logs': React.lazy(() => import('./pages/developer-logs')),
    'developer-billing': React.lazy(() => import('./pages/developer-billing')),
    'developer-retention': React.lazy(() => import('./pages/developer-retention')),
    'developer-playground': React.lazy(() => import('./pages/developer-playground')),
    'developer-signup': React.lazy(() => import('./pages/developer-signup')),
    'developer-webhooks': React.lazy(() => import('./pages/developer-webhooks')),
    'developer-apps': React.lazy(() => import('./pages/developer-apps')),
    'developer-submissions': React.lazy(() => import('./pages/developer-submissions')),
    'developer-sandbox': React.lazy(() => import('./pages/developer-sandbox')),
    'developer-payouts': React.lazy(() => import('./pages/developer-payouts')),
} as const;

/** The user the server rendered into data-user, reduced by PortalUserResource. */
function userOf(raw: string | undefined): User | null {
    const value = pageProps(raw);
    return value === null ? null : (value as unknown as User);
}

/** The page the element names, or null when the name is not one of the developer portal's. */
export function developerPage(data: DOMStringMap): React.ReactElement | null {
    const element = pageElement(data);
    const apiHost = data['apiHost'];
    if (element === null || apiHost === undefined || apiHost === '') return element;
    return <ApiHostContext.Provider value={apiHost}>{element}</ApiHostContext.Provider>;
}

function pageElement(data: DOMStringMap): React.ReactElement | null {
    const page = data['page'] ?? '';
    const user = userOf(data['user']);
    if (!Object.hasOwn(PAGES, page)) return null;
    const Page = PAGES[page as keyof typeof PAGES] as unknown as React.ComponentType<Record<string, unknown>>;
    return <Page {...(pageProps(data['props']) ?? {})} user={user} />;
}
