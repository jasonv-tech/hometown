import '../../css/app.css';

import React from 'react';
import { createRoot } from 'react-dom/client';
import { createInertiaApp } from '@inertiajs/react';
import { AppProviders } from '@/admin/providers/app-providers';
import { RootErrorBoundary } from '@/admin/providers/error-boundary';
import MissingPage from '@/admin/layouts/missing-page';

const appName = (import.meta.env['VITE_APP_NAME'] as string | undefined) ?? 'Hometown';
const pages = import.meta.glob('./pages/**/*.tsx');

void createInertiaApp({
    title: (title) => (title ? `${title} · ${appName}` : `${appName} · Admin`),
    // A page the server names but the panel does not have gets a notice inside the panel, not a blank screen.
    // A page that exists and fails to load is a real error, and reaches the error boundary as one.
    resolve: (name) => {
        const page = pages[`./pages/${name}.tsx`];
        return page ? page() : Promise.resolve({ default: MissingPage });
    },
    setup({ el, App, props }) {
        createRoot(el).render(
            <React.StrictMode>
                <RootErrorBoundary>
                    <AppProviders>
                        <App {...props} />
                    </AppProviders>
                </RootErrorBoundary>
            </React.StrictMode>,
        );
    },
    progress: {
        color: 'hsl(243 75% 59%)',
        showSpinner: false,
    },
});
