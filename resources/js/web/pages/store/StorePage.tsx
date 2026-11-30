import type { ReactElement } from 'react';
import { useState } from 'react';
import { GlassNavbar } from '@/web/components/landing/GlassNavbar';
import { FooterExtended } from '@/components/shared/FooterExtended';
import { StoreHero } from '@/web/components/store/StoreHero';
import { StoreCatalog } from '@/web/components/store/StoreCatalog';
import { BusinessInABox, ComingSoon, HowAddOnsWork } from '@/web/components/store/StoreBands';
import { DeveloperHero, OpenForDevelopers, StoreCta, StoreFaq } from '@/web/components/store/StoreDevelopers';
import type { StoreData } from '@/web/components/store/types';
import { BOX_CATEGORY } from '@/web/components/store/types';

/** /store: the apps and plugins a pro can turn on, the webapp side, the business setups, and the way in for developers. */
export default function StorePage({ store }: { store: StoreData }): ReactElement {
    const boxes = store.plugins.filter((plugin) => plugin.category === BOX_CATEGORY);
    const featured = store.plugins.find((plugin) => !plugin.free && plugin.plan === null) ?? null;
    // One search for the whole page: typed in the hero or above the shelves, it filters the same list.
    const [query, setQuery] = useState('');

    return (
        <div className="relative min-h-screen overflow-x-clip bg-background text-foreground">
            <a
                href="#main"
                className="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-[100] focus:rounded-lg focus:bg-foreground focus:px-4 focus:py-2 focus:text-background"
            >
                Skip to content
            </a>
            <GlassNavbar />
            <main id="main">
                <StoreHero plugins={store.plugins} query={query} onSearch={setQuery} />
                <StoreCatalog plugins={store.plugins} featured={featured} webapp={store.webapp} query={query} onSearch={setQuery} />
                <BusinessInABox boxes={boxes} />
                <HowAddOnsWork />
                <ComingSoon coming={store.coming} />
                <DeveloperHero open={store.developers_open} requested="/requests" partners="/developers#partners" />
                <OpenForDevelopers ideas={store.opportunities} total={store.requests_total} />
                <StoreFaq faq={store.faq} />
                <StoreCta />
            </main>
            <FooterExtended />
        </div>
    );
}
