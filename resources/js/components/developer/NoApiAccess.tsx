import React from 'react';
import { PageShell } from '@/components/layouts/PageShell';
import { languageOf, translator } from '@/portal/copy/use-copy';
import { useApiHost } from '@/portal/features/developer/api-host';
import { developerNav } from '@/portal/features/developer/developer-nav';
import EmptyState from '@/components/ui/EmptyState';
import type { User } from '@/types/user';

/** A developer page for an account without Estimate API access: how to join the beta. */
export function NoApiAccess({
    user,
    page,
    title,
    icon,
    supportEmail,
}: {
    user: User | null;
    page: string;
    title: string;
    icon: React.ReactNode;
    supportEmail: string;
}): React.ReactElement {
    const apiHost = useApiHost();

    return (
        <PageShell
            user={user}
            profileContext={null}
            currentPage={page}
            navigation={developerNav(translator(languageOf(user?.language)), apiHost)}
            homeHref="/portal/developer"
            profileLabel="Developer"
            sidebarFooter={false}
            title={title}
        >
            <EmptyState
                icon={icon}
                title="Your account has no Estimate API access yet"
                description={`The API is in private beta. Write to ${supportEmail} to join it.`}
            />
        </PageShell>
    );
}
