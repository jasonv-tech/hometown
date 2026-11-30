import '../bootstrap';
import '../../css/app.css';

import React, { Suspense } from 'react';
import { createRoot } from 'react-dom/client';
import { LoadingState } from '@/components/shared/LoadingState';
import { PortalToaster } from '@/components/shared/PortalToaster';
import { ToastProvider } from '@/providers/ToastProvider';
import { contractorPage } from './contractor-pages';
import { developerPage } from './developer-pages';

/** The portal pages served by Blade: one page per load, named by data-page on #web-app. */
const container = document.getElementById('web-app');
const page = container === null ? null : (developerPage(container.dataset) ?? contractorPage(container.dataset));

if (container !== null && page !== null) {
    createRoot(container).render(
        <React.StrictMode>
            <ToastProvider>
                <Suspense fallback={<LoadingState />}>{page}</Suspense>
                <PortalToaster />
            </ToastProvider>
        </React.StrictMode>,
    );
}
