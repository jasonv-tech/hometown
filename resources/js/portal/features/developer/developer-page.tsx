import React from 'react';
import { PageShell } from '@/components/layouts/PageShell';
import type { User } from '@/types/user';
import { languageOf, type Translate } from '@/portal/copy/use-copy';
import { useApiHost } from './api-host';
import { developerNav } from './developer-nav';
import { TermsBanner } from './terms-consent';

/** Every developer page's frame: the shell with the portal's sections, its title and its actions. */
export function DeveloperPage({
    user,
    t,
    page,
    title,
    subtitle,
    actions,
    children,
}: {
    user: User | null;
    t: Translate;
    page: string;
    title: string;
    subtitle?: React.ReactNode;
    actions?: React.ReactNode;
    children: React.ReactNode;
}): React.ReactElement {
    const apiHost = useApiHost();

    return (
        <PageShell
            user={user}
            profileContext={null}
            currentPage={page}
            navigation={developerNav(t, apiHost)}
            homeHref="/portal/developer"
            profileLabel={t('shell.profile')}
            sidebarFooter={false}
            title={title}
            subtitle={subtitle}
            actions={actions}
        >
            {/* No account yet on the signup page: the box there takes the terms. */}
            {page === 'developer-signup' ? null : <TermsBanner t={t} language={languageOf(user?.language)} />}
            {children}
        </PageShell>
    );
}
